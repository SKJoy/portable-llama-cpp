# ==============================[ LLAMA.CPP BUILDER IMAGE ]============================== #
FROM alpine:latest AS llama_cpp_builder

# Install build dependencies
RUN apk add --no-cache build-base cmake git python3 \
    linux-headers openssl-dev \
    vulkan-headers vulkan-loader-dev \
    shaderc spirv-headers spirv-tools

WORKDIR /llama.cpp-src
# ONLINE: Get LLaMA.CPP source from Git
# RUN git clone https://github.com/ggerganov/llama.cpp.git .
# OFFLINE: Use local LLaMA.CPP source
COPY llama.cpp-src/ /llama.cpp-src

# Build ONLY llama-server (disabling Web UI, tests, and CLI tools)
RUN cmake -B build -Wdev -Werror=dev -Werror=unused-cli \
    -D CMAKE_BUILD_TYPE=Release \
    -D LLAMA_BUILD_SERVER=ON \
    -D LLAMA_BUILD_UI=OFF \
    -D LLAMA_BUILD_EXAMPLES=OFF \
    -D LLAMA_BUILD_TESTS=OFF \
    -D GGML_VULKAN=ON \
    -D GGML_CCACHE=OFF && \
    cmake --build build --config Release --target llama-server -j$(nproc)

# --- STRIP EVERYTHING ---
RUN find /llama.cpp-src/build/bin -name "*.so*" -exec strip {} \; \
 && strip /llama.cpp-src/build/bin/llama-server

# ==============================[ PRODUCTION IMAGE ]============================== #
FROM alpine:latest
EXPOSE 80 443 8000 9931

# Install fundamental system software
RUN apk add --no-cache curl openssl bash ca-certificates iptables iproute2

# Deploy LLaMA.CPP from builder image
RUN apk add --no-cache libgomp \
    vulkan-loader mesa-vulkan-ati mesa-vulkan-intel mesa-vulkan-layers mesa-vulkan-nouveau \
    mesa-vulkan-swrast mesa-vulkan-virtio

COPY --from=llama_cpp_builder /llama.cpp-src/build/bin/*.so* /usr/local/lib/
COPY --from=llama_cpp_builder /llama.cpp-src/build/bin/llama-server /usr/local/bin/llama-server

# Ensure all LLaMA.CPP dependencies are met; otherwise break the image build process
RUN set -eu; \
    out="$(ldd /usr/local/bin/llama-server 2>&1)"; \
    printf '%s\n' "$out"; \
    echo "$out" | grep -Eqi 'not found|Error loading shared library|cannot load' && exit 1 || true

# Install additional software
RUN apk add --no-cache redis nodejs npm nginx supervisor

# Setup NodeJS Cache proxy
WORKDIR /Cache
RUN npm install ioredis --production && npm cache clean --force

# Install NetBird using the official NetBird installation script for Alpine
RUN curl -fsSL https://pkgs.netbird.io/install.sh | sh

# Copy all files to the container
COPY Volume/ /

# Set environment variables with defaults
ENV AUTHENTICATION_TOKEN=""
ENV SSL_DOMAIN="*"

ENV LLM_ACTIVE_MODEL=2
ENV LLM_API_KEY="Very-N|c3.Long&Enough(api_KEY-for+LLaMA.CPP)"
ENV LLM_CONTEXT_SIZE=32768
ENV LLM_IDLE_TIMEOUT=3600
ENV LLM_MIN_P=0.0
ENV LLM_OUTPUT_TOKEN=2048
ENV LLM_PARALLEL_CHAT=1
ENV LLM_SLOT_PROMPT_SIMILARITY=0.10
ENV LLM_TEMPERATURE=1.0
ENV LLM_THREAD=2
ENV LLM_TOP_K=64
ENV LLM_TOP_P=0.95

ENV CACHE_ENABLED=1
ENV CACHE_REDIS_CONNECTION="redis://127.0.0.1:6379"
ENV CACHE_REDIS_MEMORY_LIMIT=1024
ENV CACHE_TTL=86400
ENV CACHE_UPSTREAM_ACTIVITY_TIMEOUT_MS=3600000
ENV CACHE_UPSTREAM_API_KEY="${LLM_API_KEY}"
ENV CACHE_UPSTREAM_CONNECTION_TIMEOUT_MS=15000
ENV CACHE_UPSTREAM_URL="http://127.0.0.1:8080"

ENV NETBIRD_MANAGEMENT_URL=""
ENV NETBIRD_SETUP_KEY=""
ENV NETBIRD_HOSTNAME="portable-llama-cpp"

ENV TIANJI_BASE_URL=""
ENV TIANJI_FEED_SIGNATURE=""
ENV TIANJI_FEED_SOURCE="Portable LLaMA.CPP"
ENV TIANJI_FEED_TAG="\"llama.cpp\", \"llama\", \"portable\", \"plc\""
ENV TIANJI_FEED_URL=""

# Launch container
WORKDIR /
ENTRYPOINT ["bash", "/Application/Start.sh"]
