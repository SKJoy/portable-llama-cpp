# 🤖 Portable **LLaMA.CPP**: Your **personal** AI engine

An **out of the box** functional **AI** inference package. It is based on **LLaMA.CPP** **LLM inference** engine. Deploy with **Docker** and you are ready to **chat**, interact with **tool calls** and regular **AI assisted** tasks.

- 🌟 Support for both **CPU only** and **GPU** (nVidia, ATI & Intel)
- 🌟 Automatic model download from **Hugging Face**
- 🌟 **Bearer** authentication
- 🌟 **OpenAI** compatible API
- 🌟 Exact match **Redis** cache like **LiteLLM**
- 🌟 **Netbird** (VPN) & **Tianji** (live feed) support
- 🌟 **Edge** deployment friendly

💡 Remember, more **RAM** and more **CPU** is to key to better performance for **LLM** inference; particularly with **GPU** resource. **NVMe** storage backend loads the models faster.

## 🚀 Quick launch

⚠️ It may take some time to download initial models upon first launch, be patient. Check container log for update.

---

### 🐳 One line [**Docker** container launcher](https://cdn.cozmi.me/plc/generate.php)

This is the recommended way. The example below are for the bare minimal technical demonstration. Check `⚙️ Automated deployment` section too.

### 💻 **CPU** only

```bash
docker run -d \
    --name portable-llama-cpp \
    -e AUTHENTICATION_TOKEN="Secret-Authorization-Token" \
    -v ./Model:/LLaMA.CPP/Model \
    -p 65496:80 \
    skjoy2001/portable-llama-cpp:latest
```

### 🧊 **nVidia**

```bash
docker run -d \
    --name portable-llama-cpp \
    -e AUTHENTICATION_TOKEN="Secret-Authorization-Token" \
    -v ./Model:/LLaMA.CPP/Model \
    -p 65496:80 \
    --gpus all \
    skjoy2001/portable-llama-cpp:latest
```

### 🧊 **ATI**/**Intel** (**Vulkan**)

```bash
docker run -d \
    --name portable-llama-cpp \
    -e AUTHENTICATION_TOKEN="Secret-Authorization-Token" \
    -v ./Model:/LLaMA.CPP/Model \
    -p 65496:80 \
    --device /dev/dri:/dev/dri \
    skjoy2001/portable-llama-cpp:latest
```

## 🧠 Default models

⚠️ **WARNING**: Container will not function untill all the default models are available. Check container log for model availability status.

---

**Portable LLaMA.CPP** will try to download the default models on it's own. However, model load will fail if a download is interrupted. You can restart the container to download missing models again, or you can download the models manually.

**Model folder**: `Model` (on host)

You can also download other compatible models manually instead of default models. Customize model templates in `Configuration/Model` folder to adjust with your customization.

### General: `Google Gemma 4 E4B Q4`
- #### Main
    - URL: `https://huggingface.co/unsloth/gemma-4-E4B-it-qat-GGUF/resolve/main/gemma-4-E4B-it-qat-UD-Q4_K_XL.gguf`
    - Local file: `General.gguf`
- #### MTP
    - URL: `https://huggingface.co/unsloth/gemma-4-E4B-it-qat-GGUF/resolve/main/mtp-gemma-4-E4B-it.gguf`
    - Local file: `General-MTP.gguf`
- #### MMProj
    - URL: `https://huggingface.co/unsloth/gemma-4-E4B-it-qat-GGUF/resolve/main/mmproj-F32.gguf`
    - Local file: `General-MMProj.gguf`

### Autocomplete: `Google Gemma 4 E2B Q4`
- #### Main
    - URL: `https://huggingface.co/unsloth/gemma-4-E2B-it-qat-GGUF/resolve/main/gemma-4-E2B-it-qat-UD-Q4_K_XL.gguf`
    - Local file: `Autocomplete.gguf`
- #### MTP
    - URL: `https://huggingface.co/unsloth/gemma-4-E2B-it-qat-GGUF/resolve/main/mtp-gemma-4-E2B-it.gguf`
    - Local file: `Autocomplete-MTP.gguf`

### Text embed: `Nomic Embed Text Q4`
- URL: `https://huggingface.co/nomic-ai/nomic-embed-text-v1.5-GGUF/resolve/main/nomic-embed-text-v1.5.Q4_K_M.gguf`
- Local file: `Text-Embed.gguf`

### Rerank: `Qwen 3 Reranker 0.6B Q8`
- URL: `https://huggingface.co/ggml-org/Qwen3-Reranker-0.6B-Q8_0-GGUF/resolve/main/qwen3-reranker-0.6b-q8_0.gguf`
- Local file: `Rerank.gguf`

## 💡 How it works?

**Start** the container => Automatic **model download** => **Connect** your AI client => **DONE**

**That is it**, no extra configuration required. Just connect your AI client the same way you connect it to another **OpenAI compatible API** provider; and your are good to go.

### 📡 How to connect AI clients?

All OpenAI compatible AI clients are more or less the same. The user interface may be different; but all of them just require some basic connection information and you are good to go;

- `URL`: URL to your **Portable LLaMA.CPP** instance. It should be something similar to `http://127.0.0.1:65496/v1` for a local instance. It should be something like `http://plc.example.com/v1` if you host it on the internet. Use **HTTPS** protocol for secured access with your domain name; like `https://plc.example.com/v1`. Note that, either your AI client needs to accept self signed SSL certificate or you need to import your real SSL certificate for **HTTPS** secured connection to work.
- `API key`: The authentication token you configured the **Portable LLaMA.CPP** with. Check below for more information on how to secure your **Portable LLaMA.CPP** with **Bearer** authentication token.
- `Model`: Most AI clients can list the **available models** once they are **connected**. Check below for more information on **public model names** that you can use with your AI clients.

**That should be it** and your AI client is **good to go**!

## ❄️ Environment variables

### 📦 Deployment

- `AUTHENTICATION_TOKEN`: Secure with **Bearer** authentication token. Your **AI** clients/agents will need this **token** to connect to **Portable LLaMA.CPP**. Use **comma** separated keys for multiple key based authentication.
- `SSL_DOMAIN`: Let the system generate a self signed **SSL certificate** for secure **HTTPS** connection to your **Portable LLaMA.CPP** instance. Note that your **AI** clients must support **self signed SSL certificate** for this to work. You can also import your own real **SSL certificate** with a **mounted volume** and **Portable LLaMA.CPP** won't overwrite them.

### 🧠 LLM

- `LLM_ACTIVE_MODEL`: Number of models to keep in memory at the same time.
- `LLM_API_KEY`: Protect direct LAN access; single key.
- `LLM_CONTEXT_SIZE`: Total context size. This context size is equally distributed across the specified `LLM_PARALLEL_CHAT`.
- `LLM_IDLE_TIMEOUT`: Unloads a model after this period to save memory.
- `LLM_MIN_P`: Defaults to `0.05`.
- `LLM_OUTPUT_TOKEN`: Maximum amount of tokens to generate for each message.
- `LLM_PARALLEL_CHAT`: Number or concurrent chats/messages to process at a time.
- `LLM_SLOT_PROMPT_SIMILARITY`: Internal **KV cache** match ratio.
- `LLM_TEMPERATURE`: Defaults to `0.9`.
- `LLM_THREAD`: Number of **CPU cores** to use in total. Default is `2`.
- `LLM_TOP_K`: Defaults to `0`
- `LLM_TOP_P`: Defaults to `0.95`.

### ♻️ Cache

- `CACHE_REDIS_MEMORY_LIMIT`: **Exact match Redis** cache memory limit. Default is `1024` megabytes.
- `CACHE_REDIS_CONNECTION`: Customize this if you want to use an **external dedicated Redis** for **exact match** cache. Default is `redis://127.0.0.1:6379` for the built in **Redis**.
- `CACHE_TTL`: **Exact match Redis cache** expiry period. Each cached response is removed after this **duration**. Default is `86400` seconds.
- `CACHE_UPSTREAM_API_KEY`: Same as `LLM_API_KEY` if using internal **LLaMA.CPP** engine.

### 🛰️ Netbird

- `NETBIRD_MANAGEMENT_URL`: Netbird management URL to connect to the Netbird VPN plane.
- `NETBIRD_SETUP_KEY`: One time automatic setup key for Netbird VPN.
- `NETBIRD_HOSTNAME`: Custom hostname for Netbird VPN plane, e.g.: `plc-instance-name`.

### 💬 Tianji

- `TIANJI_BASE_URL`: Tianji live feed base URL; e.g.: `https://tianji.example.com`.
- `TIANJI_FEED_SIGNATURE`: Live feed signature as conjfigured over Tianji instance.
- `TIANJI_FEED_SOURCE`: Custom name of your Portable LLaMA.CPP instance for Tianji live feed, e.g.: `PLC / Instance name`.
- `TIANJI_FEED_TAG`: Tags for Tianji live feed; escape double quotes, e.g.: `\"llama.cpp\", \"llama\", \"portable\", \"plc\"`.

## 📂 Volume

- `/LLaMA.CPP/Configuration/Model`: Model configuration template.
- `/LLaMA.CPP/Model`: **Downloaded models** are kept here for **persistence**. Models are **not downloaded again** if already **found here**.
- `/SSL`: Self signed SSL certificates are kept here. Certificates are **not generated** if already **found here**. Keep your real **SSL certificates** here as `certificate.pem` and `key.pem` and **Portable LLaMA.CPP** will use your real **SSL certificates**. Your certificate files **must be** of **PEM** format.
- `/var/lib/netbird`: Persistent **Netbird** VPN state. **Netbird** connection breaks without this persistent mounted volume.

## 🧠 LLM profile (public model name)

**LLM profiles** are the public **model names** that your **AI** client/agent see when connecting to **Portable LLaMA.CPP**. Internal models are configured with **profile based** custom names for organized accessibility.

- `General`: **Knowledgeable** but relatively slower; **REASONING** | **TOOL CALLING** | **VISION**. For general purpose use.
- `Text-Embed`: Medium performance; **TEXT EMBEDDING**. For text based **RAG** like tasks.
- `Rerank`: Typical reranker model; fast enough.
- `Autocomplete`: **Typing autocompletion** for both general purpose & coding.

Internal models are **subject to change** over time. Profile based models are planned to have static and permanent names to allow seamless in place instant replacement.

## ♻️ Super charged memory cache

This can super charge your regular AI jobs, particularly where AI agents keep repeating prompts/messages. **Portable LLaMA.CPP** stores entire message chain in memory and keeps waiting if you/agent sends the exact same prompt/message again; the response is sent instantly from the memory cache like a bolt! The message doesn't even reach the backend **LLM engine**. This is much like **LiteLLM Redis cache**. You can adjust the memory consumption and cache duration with **environment** variables.

Want to **taste** it? Just hit **refresh** to an **existing** response!

## ⚙️ Automated deployment

Save the following as a shell script `portable-llama-cpp.sh` and use whenever you want to deploy the **Portable LLaMA.CPP** container; ready to operate.

- GPU optimization: **Automatic**
- Total context size: `32K`
- Models to keep loaded: `2`
- Token generation limit: `4K`
- Number of CPU to use: `4`
- Memory limit: `8GB`
- Authentication: **Enabled** with **Bearer** token

The following script will spin up a **Portable LLaMA.CPP** container with the above features. It will remove any previous left over instance before starting the new one.

```sh
#!/bin/sh

# GPU detection
GPU_FLAG=""
{ command -v nvidia-smi >/dev/null 2>&1 || [ -e /dev/nvidia0 ]; } && GPU_FLAG="--gpus all $GPU_FLAG"
ls /dev/dri/renderD* >/dev/null 2>&1 && GPU_FLAG="--device /dev/dri:/dev/dri $GPU_FLAG"

docker pull skjoy2001/portable-llama-cpp:latest; \
  docker container rm -f portable-llama-cpp; \
  docker run -d \
    --name portable-llama-cpp \
    --restart unless-stopped \
    -e AUTHENTICATION_TOKEN="---[BEARER_AUTHENTICATION_TOKEN---]" \
    -e LLM_CONTEXT_SIZE=32768 \
    -e LLM_OUTPUT_TOKEN=4096 \
    -e LLM_THREAD=4 \
    -v ./Configuration:/LLaMA.CPP/Configuration \
    -v ./Model:/LLaMA.CPP/Model \
    -v ./NetBird:/var/lib/netbird \
    -p 65496:80 \
    --cpus "4" \
    --memory "8g" \
    --memory-swap "8g" \
    $GPU_FLAG skjoy2001/portable-llama-cpp:latest
```

The `generate.php` script is provided for a hosted configuration generator. It can act as an one line deployment provider.

## 🛠️ Model customization

- Download **GGUF** model files and put them into the `Model` folder (on host) with corresponding name
- Customize model templates in `Configuration/Model` folder (on host) if required

## 🛰️ Netbird

Priviledged network capacity is required for the **Docker** container to establish **Netbird** VPN connection.

- `--cap-add=NET_ADMIN`
- `--device=/dev/net/tun`

## 🐳 **Docker compose** deployment

- Rename `example.env` to `.env` and customize
- Rename `example.plc.env` to `plc.env` and customize
- Deploy: `docker compose up -d`

## 🛠️ Troubleshooting

- Check for incorrect **environment variable** values.
- Is your **Portable LLaMA.CPP** reachable over the network/internet?
- Check the **Bearer** authentication token.
- Does your AI client/agent accept **self signed SSL certificate**?
- Check for correct port you are connecting to.
- **CloudFlare proxy** can interrupt **long running** operations.

## 🏗️ Build note

- Clone **LLaMA.CPP** source at `Build/llama.cpp-src` path; or check `Dockerfile` for online compilation

## 😀 With assistance

- **Cozmi**
- Google **Gemini**