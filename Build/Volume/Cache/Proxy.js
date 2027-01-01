// Proxy.js — Cache proxy in front of llama.cpp (llama-server)
// Single clean file. Same env vars, same defaults.

const http = require('http');
const https = require('https');
const crypto = require('crypto');
const { StringDecoder } = require('string_decoder');
const Redis = require('ioredis');

// ============================================================
// CONFIGURATION
// ============================================================
const CACHE_REDIS_CONNECTION = process.env.CACHE_REDIS_CONNECTION || 'redis://127.0.0.1:6379';
const CACHE_TTL = parseInt(process.env.CACHE_TTL || '86400', 10);
const CACHE_ENABLED = process.env.CACHE_ENABLED !== '0';

const UPSTREAM_API_KEY = process.env.CACHE_UPSTREAM_API_KEY || 'Very-N|c3.Long&Enough(api_KEY-for+LLaMA.CPP)';
const UPSTREAM_URL = process.env.CACHE_UPSTREAM_URL || 'http://127.0.0.1:8080';
const UPSTREAM_ACTIVITY_TIMEOUT_MS = parseInt(process.env.CACHE_UPSTREAM_ACTIVITY_TIMEOUT_MS || String(60 * 60 * 1000), 10);
const UPSTREAM_CONNECTION_TIMEOUT_MS = parseInt(process.env.CACHE_UPSTREAM_CONNECTION_TIMEOUT_MS || '15000', 10);

const HEARTBEAT_INTERVAL_MS = parseInt(process.env.CACHE_HEARTBEAT_INTERVAL_MS || '15000', 10);
const LISTENING_PORT = parseInt(process.env.CACHE_LISTENING_PORT || '8000', 10);
const MAXIMUM_REQUEST_SIZE_BYTE = parseInt(process.env.CACHE_MAXIMUM_REQUEST_SIZE_BYTE || String(32 * 1024 * 1024), 10);

const logStatus = (Subject, Label, Information = '') => {
    Subject = Subject.padEnd(22);
    Label = Label.padEnd(32);

    console.log(`[${new Date().toISOString()}] ♻️ ${Subject} ▶️  ${Label} ℹ️  ${Information}`);
};

// ============================================================
// REDIS
// ============================================================
const redis = new Redis(CACHE_REDIS_CONNECTION, {
    lazyConnect: false,
    maxRetriesPerRequest: 2,
    enableOfflineQueue: false,          // fail fast instead of queueing during an outage
    retryStrategy: (times) => Math.min(times * 500, 5000),
});

redis.on('error', (err) => {
    console.error(`[REDIS] ${err.code || err.message}`);
});

redis.on('ready', () => logStatus('🧱  Redis', 'Connected', 'Cache online'));

const cacheGet = async (key) => {
    if (!CACHE_ENABLED || redis.status !== 'ready') return null;
    try {
        return await redis.get(key);
    } catch (e) {
        console.error(`[WARN] Redis GET: ${e.message}`);
        return null;
    }
};

const cacheSet = async (key, value) => {
    if (!CACHE_ENABLED || redis.status !== 'ready') return false;
    try {
        await redis.set(key, value, 'EX', CACHE_TTL);
        // logStatus('💾  Stored', key.slice(0, 40) + '…', '(saved to Redis)');
        return true;
    } catch (e) {
        console.error(`[WARN] Redis SET: ${e.message}`);
        return false;
    }
};

// ============================================================
// HELPERS
// ============================================================
const HOP_BY_HOP = new Set([
    'connection', 'keep-alive', 'proxy-authenticate', 'proxy-authorization',
    'te', 'trailer', 'transfer-encoding', 'upgrade', 'host',
]);

const cleanHeaders = (headers) => {
    const out = {};
    for (const [k, v] of Object.entries(headers || {})) {
        if (!HOP_BY_HOP.has(k.toLowerCase())) out[k] = v;
    }
    return out;
};

// Backpressure-aware write. Returns a promise that resolves when the
// kernel accepts the chunk (immediately, or after 'drain').
const writeChunk = (res, chunk) => {
    if (res.writableEnded || res.destroyed) return Promise.resolve();
    if (res.write(chunk)) return Promise.resolve();
    return new Promise((resolve) => res.once('drain', resolve));
};

// ============================================================
// UPSTREAM REQUEST FACTORY
// ============================================================
function createUpstream(url, method, headers) {
    const base = UPSTREAM_URL.startsWith('https') ? https : http;

    const req = base.request(`${UPSTREAM_URL}${url}`, { method, headers });

    let connectTimer = null;
    let totalTimer = null;

    const clearConnectTimer = () => {
        if (connectTimer) { clearTimeout(connectTimer); connectTimer = null; }
    };

    const clearTotalTimer = () => {
        if (totalTimer) { clearTimeout(totalTimer); totalTimer = null; }
    };

    const armTotalTimer = () => {
        clearTotalTimer();
        totalTimer = setTimeout(() => {
            logStatus('⏱️  Upstream idle timeout', url,
                `No upstream data for ${Math.round(UPSTREAM_ACTIVITY_TIMEOUT_MS / 60000)} min`);
            req.destroy(Object.assign(new Error('total timeout: no upstream data'), {
                code: 'UPSTREAM_IDLE_TIMEOUT',
            }));
        }, UPSTREAM_ACTIVITY_TIMEOUT_MS);
    };

    // 1. Connect timeout — only for genuinely new sockets.
    req.on('socket', (socket) => {
        if (socket.connecting) {
            connectTimer = setTimeout(() => {
                clearConnectTimer();
                logStatus('⚠️  Upstream connection timeout', url,
                    `Upstream connection failed in ${UPSTREAM_CONNECTION_TIMEOUT_MS}ms`);
                req.destroy(Object.assign(new Error('connect timeout'), {
                    code: 'UPSTREAM_CONNECTION_TIMEOUT',
                }));
            }, UPSTREAM_CONNECTION_TIMEOUT_MS);

            socket.once('connect', clearConnectTimer);
            socket.once('error', clearConnectTimer);
            socket.once('close', clearConnectTimer);
        }
    });

    // 2. Total lifecycle budget — refreshed on every upstream byte.
    armTotalTimer();
    req.on('response', (upRes) => {
        upRes.on('data', armTotalTimer);   // any byte => we are alive
    });

    // 3. Guaranteed cleanup on every exit path.
    req.on('close', () => {
        clearConnectTimer();
        clearTotalTimer();
    });

    req.on('error', clearTotalTimer);

    return req;
}

// ============================================================
// STREAM REPLAY (cache HIT)
// ============================================================
const replayStream = async (res, body) => {
    res.writeHead(200, {
        'Content-Type': 'text/event-stream',
        'Cache-Control': 'no-cache',
        'Connection': 'keep-alive',
        'X-Cache': 'HIT',
    });

    // Preserve SSE event framing: split on blank-line separators, re-add them.
    const events = body.split('\n\n');
    for (let i = 0; i < events.length; i++) {
        if (!events[i]) continue;
        await writeChunk(res, events[i] + '\n\n');
    }

    if (!res.writableEnded) res.end();
};

// ============================================================
// SERVER
// ============================================================
const server = http.createServer(async (req, res) => {
    // ---- CORS ----
    res.setHeader('Access-Control-Allow-Origin', '*');
    res.setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
    res.setHeader('Access-Control-Allow-Headers', '*');

    if (req.method === 'OPTIONS') { res.writeHead(204); res.end(); return; }

    // ---- Health ----
    if (req.url === '/health') {
        const ok = redis.status === 'ready';
        res.writeHead(ok ? 200 : 503, { 'Content-Type': 'application/json' });
        res.end(JSON.stringify({
            status: ok ? 'ok' : 'degraded',
            redis: redis.status,
            cacheEnabled: CACHE_ENABLED,
            uptime: Math.round(process.uptime()),
        }));
        return;
    }

    // ============================ GET ============================
    if (req.method === 'GET') {
        const upstream = createUpstream(req.url, 'GET', {
            'Authorization': `Bearer ${UPSTREAM_API_KEY}`,
            'Accept': req.headers['accept'] || 'application/json',
        });

        upstream.on('response', (upRes) => {
            res.writeHead(upRes.statusCode, cleanHeaders(upRes.headers));
            upRes.pipe(res);
        });

        upstream.on('error', (err) => {
            if (!res.headersSent && !res.writableEnded) {
                res.writeHead(502, { 'Content-Type': 'application/json' });
                res.end(JSON.stringify({ error: 'Upstream unreachable', details: err.message }));
            }
            logStatus('❌  Error', req.url, `${err.code || err.message}`);
        });

        res.on('close', () => { if (!res.writableEnded) upstream.destroy(); });

        req.pipe(upstream);
        return;
    }

    // ============================ POST ============================
    if (req.method === 'POST') {
        const chunks = [];
        let size = 0;
        let aborted = false;

        req.on('data', (c) => {
            if (aborted) return;
            size += c.length;
            if (size > MAXIMUM_REQUEST_SIZE_BYTE) {
                aborted = true;
                req.destroy();
                if (!res.headersSent) {
                    res.writeHead(413, { 'Content-Type': 'application/json' });
                    res.end(JSON.stringify({ error: 'Payload too large', maxBytes: MAXIMUM_REQUEST_SIZE_BYTE }));
                }
                return;
            }
            chunks.push(c);
        });

        req.on('aborted', () => {
            aborted = true;
            logStatus('🚫  Upstream disconnected', req.url, 'Disconnected during upload');
        });

        req.on('error', (e) => {
            if (!aborted) logStatus('❌  Request error', req.url, `${e.message}`);
        });

        req.on('end', async () => {
            if (aborted || res.writableEnded) return;

            const body = Buffer.concat(chunks).toString('utf8');

            // --- Cache key: URL + sha256(body) ---
            const bypass = req.headers['x-no-cache'] === '1' || !CACHE_ENABLED;
            const hash = crypto.createHash('sha256').update(body).digest('hex');
            const cacheKey = `llm:${req.url}:${hash}`;

            // --- Cache lookup ---
            if (!bypass) {
                const cached = await cacheGet(cacheKey);
                if (cached) {
                    logStatus('🚀  Hit', req.url, 'Served from cache');
                    // Content-Type decides replay mode; default to JSON.
                    const ct = req.headers['x-cache-as'] || 'application/json';
                    if (ct === 'text/event-stream') {
                        await replayStream(res, cached);
                    } else {
                        res.writeHead(200, { 'Content-Type': ct, 'X-Cache': 'HIT' });
                        res.end(cached);
                    }
                    return;
                }
            }

            // logStatus('❌  Miss', req.url, 'Routing to upstream');

            // --- Body decoder (UTF-8 safe across chunk boundaries) ---
            const decoder = new StringDecoder('utf8');
            let buffer = '';
            let completedNormally = false;
            let isStream = false;
            let clientDisconnected = false; // Prevent false positive report of connection drop from upstream // Suggested by #Gemini
            let heartbeat = null;

            const cleanup = () => {
                if (heartbeat) { clearInterval(heartbeat); heartbeat = null; }
            };

            const startHeartbeat = () => {
                if (heartbeat) return;
                heartbeat = setInterval(() => {
                    if (!res.writableEnded) res.write(':\n\n');
                }, HEARTBEAT_INTERVAL_MS);
            };

            const upstream = createUpstream(req.url, 'POST', {
                'Authorization': `Bearer ${UPSTREAM_API_KEY}`,
                'Content-Type': req.headers['content-type'] || 'application/json',
                'Accept': '*/*',
            });

            // Client disconnect => abort upstream.
            res.on('close', () => {
                if (!res.writableEnded) {
                    clientDisconnected = true; // Prevent false positive report of connection drop from upstream // Suggested by #Gemini

                    upstream.destroy();
                    // logStatus('🚫  Client disconnected', req.url, 'Upstream routing cancelled');
                }
            });

            upstream.on('response', async (upRes) => {
                const contentType = upRes.headers['content-type'] || '';
                isStream = contentType.includes('text/event-stream');

                if (isStream) {
                    res.writeHead(200, {
                        'Content-Type': 'text/event-stream',
                        'Cache-Control': 'no-cache',
                        'Connection': 'keep-alive',
                        'X-Cache': 'MISS',
                    });

                    startHeartbeat();
                } else {
                    res.writeHead(upRes.statusCode, cleanHeaders(upRes.headers));
                }

                upRes.on('data', (chunk) => {
                    const DecoderBuffer = decoder.write(chunk); //console.log(`[DEBUG] ${DecoderBuffer}`);
                    buffer += DecoderBuffer;

                    // Adding .catch(() => {}) on writeChunk(res, DecoderBuffer) handles any rejected promise
                    // if res closes or gets destroyed mid-write while streaming chunks from upRes
                    // Suggested by Gemini
                    writeChunk(res, DecoderBuffer).catch(() => {});
                });

                upRes.on('end', async () => {
                    completedNormally = true;
                    cleanup();
                    
                    const DecoderBuffer = decoder.end();
                    buffer += DecoderBuffer;
                    await writeChunk(res, DecoderBuffer);

                    // Only cache complete 200 responses.
                    if (!bypass && upRes.statusCode === 200 && buffer.length > 0) {
                        await cacheSet(cacheKey, buffer);
                    }

                    if (!res.writableEnded) res.end();
                });

                upRes.on('error', (e) => {
                    cleanup();

                    if (!clientDisconnected)logStatus('❌  Upstream error', req.url, `${e.message}`); // Prevent false positive report of connection drop from upstream // Suggested by #Gemini
                });

                upRes.on('close', () => {
                    cleanup();
                    if (!completedNormally) {
                        // logStatus('⚠️  Upstream closed', req.url, 'Upstream ended prematurely');
                    }
                });
            });

            upstream.on('error', (err) => {
                cleanup();
                if (clientDisconnected) return; // Prevent false positive report of connection drop from upstream // Suggested by #Gemini

                const msg = err.code || err.message;

                const kind = err.code === 'UPSTREAM_CONNECTION_TIMEOUT' ? 'UPSTREAM_CONNECTION_TIMEOUT_EXCEEDED'
                    : err.code === 'UPSTREAM_IDLE_TIMEOUT' ? 'UPSTREAM_IDLE_TIMEOUT_EXCEEDED'
                    : 'UPSTREAM_ERROR';

                logStatus('❌  ' + kind, req.url, `${msg}`);

                if (!res.headersSent && !res.writableEnded) {
                    res.writeHead(502, { 'Content-Type': 'application/json' });
                }

                if (isStream && !res.writableEnded) {
                    res.write(`data: ${JSON.stringify({
                        error: { message: `LLM engine failure: ${msg}`, type: kind.toLowerCase() },
                    })}\n\n`);
                    res.end();
                } else if (!res.writableEnded) {
                    res.end(JSON.stringify({ error: 'Upstream failed', details: msg }));
                }
            });

            upstream.write(body);
            upstream.end();
        });

        return;
    }

    // ============================ FALLBACK ============================
    res.writeHead(405, { 'Content-Type': 'application/json' });
    res.end(JSON.stringify({ error: 'Method Not Allowed' }));
});

// ============================================================
// SERVER-LEVEL SETTINGS
// ============================================================
server.timeout = 0;                 // no global idle timeout
server.keepAliveTimeout = 65000;    // > Nginx keepalive_timeout
server.headersTimeout = 66000;

server.on('clientError', (err, socket) => {
    if (socket.writable) socket.end('HTTP/1.1 400 Bad Request\r\n\r\n');
});

server.on('error', (err) => {
    console.error(`❌  Server error: ${err.code || err.message}`);
    process.exit(1);
});

// ============================================================
// STARTUP / SHUTDOWN
// ============================================================
server.listen(LISTENING_PORT, `0.0.0.0`, () => {
    logStatus(`🌐  Proxy`, `http://0.0.0.0:${LISTENING_PORT}`, `${UPSTREAM_URL}`);
    // logStatus(`🔑  Upstream`, `API key`, `${UPSTREAM_API_KEY}`);
    logStatus(`🔌  Upstream`, `Connection timeout`, `${Math.round(UPSTREAM_CONNECTION_TIMEOUT_MS / 1000)} Sec`);
    logStatus(`📡  Upstream`, `Idle timeout`, `${Math.round(UPSTREAM_ACTIVITY_TIMEOUT_MS / 60000)} Min`);
});

const shutdown = (sig) => {
    logStatus('🛑  Shutdown', sig, 'Draining');
    server.close(() => {
        redis.quit().catch(() => {});
        process.exit(0);
    });
    setTimeout(() => process.exit(1), 10000).unref();
};

process.on('SIGINT', () => shutdown('SIGINT'));
process.on('SIGTERM', () => shutdown('SIGTERM'));
process.on('uncaughtException', (err) => console.error(`❌  ${err.stack || err.message}`));
process.on('unhandledRejection', (reason) => console.error(`❌  Unhandled rejection: ${reason}`));

