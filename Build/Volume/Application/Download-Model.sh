#!/bin/bash

MODEL_PATH="/LLaMA.CPP/Model/"

### Maintenance / Begin
# rm -f "${MODEL_PATH}Autocomplete.gguf"
### Maintenance / End

# Download to a temporary file and rename it on success, so that a failed or
# interrupted download is retried on the next start
DownloadModel() {
    [ -f "${MODEL_PATH}${1}" ] && return

    if curl -fL "${2}" -o "${MODEL_PATH}${1}.part"; then
        mv "${MODEL_PATH}${1}.part" "${MODEL_PATH}${1}"
    else
        echo "- Failed to download ${1}; restart the container to retry"
    fi
}

echo "- Downloading models; please wait..."

# General
DownloadModel "General.gguf" "https://huggingface.co/unsloth/gemma-4-E4B-it-qat-GGUF/resolve/main/gemma-4-E4B-it-qat-UD-Q4_K_XL.gguf"
DownloadModel "General-MMProj.gguf" "https://huggingface.co/unsloth/gemma-4-E4B-it-qat-GGUF/resolve/main/mmproj-F32.gguf"
DownloadModel "General-MTP.gguf" "https://huggingface.co/unsloth/gemma-4-E4B-it-qat-GGUF/resolve/main/mtp-gemma-4-E4B-it.gguf"

# Autocomplete
DownloadModel "Autocomplete.gguf" "https://huggingface.co/unsloth/gemma-4-E2B-it-qat-GGUF/resolve/main/gemma-4-E2B-it-qat-UD-Q4_K_XL.gguf"
DownloadModel "Autocomplete-MTP.gguf" "https://huggingface.co/unsloth/gemma-4-E2B-it-qat-GGUF/resolve/main/mtp-gemma-4-E2B-it.gguf"

# Text-Embed
DownloadModel "Text-Embed.gguf" "https://huggingface.co/nomic-ai/nomic-embed-text-v1.5-GGUF/resolve/main/nomic-embed-text-v1.5.Q4_K_M.gguf"

# Rerank
DownloadModel "Rerank.gguf" "https://huggingface.co/ggml-org/Qwen3-Reranker-0.6B-Q8_0-GGUF/resolve/main/qwen3-reranker-0.6b-q8_0.gguf"

# ls "${MODEL_PATH}" -lh
# echo "- Model download complete"

