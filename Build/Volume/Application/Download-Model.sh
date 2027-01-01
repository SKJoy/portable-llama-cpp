#!/bin/bash

MODEL_PATH="/LLaMA.CPP/Model/"

### Maintenance / Begin
# rm -f "${MODEL_PATH}Autocomplete.gguf"
### Maintenance / End

echo "- Downloading models; please wait..."

# General
[ ! -f "${MODEL_PATH}General.gguf" ] && curl -L "https://huggingface.co/unsloth/gemma-4-E4B-it-qat-GGUF/resolve/main/gemma-4-E4B-it-qat-UD-Q4_K_XL.gguf" -o "${MODEL_PATH}General.gguf"
[ ! -f "${MODEL_PATH}General-MMProj.gguf" ] && curl -L "https://huggingface.co/unsloth/gemma-4-E4B-it-qat-GGUF/resolve/main/mmproj-F32.gguf" -o "${MODEL_PATH}General-MMProj.gguf"
[ ! -f "${MODEL_PATH}General-MTP.gguf" ] && curl -L "https://huggingface.co/unsloth/gemma-4-E4B-it-qat-GGUF/resolve/main/mtp-gemma-4-E4B-it.gguf" -o "${MODEL_PATH}General-MTP.gguf"

# Autocomplete
[ ! -f "${MODEL_PATH}Autocomplete.gguf" ] && curl -L "https://huggingface.co/unsloth/gemma-4-E2B-it-qat-GGUF/resolve/main/gemma-4-E2B-it-qat-UD-Q4_K_XL.gguf" -o "${MODEL_PATH}Autocomplete.gguf"
[ ! -f "${MODEL_PATH}Autocomplete-MTP.gguf" ] && curl -L "https://huggingface.co/unsloth/gemma-4-E2B-it-qat-GGUF/resolve/main/mtp-gemma-4-E2B-it.gguf" -o "${MODEL_PATH}Autocomplete-MTP.gguf"

# Text-Embed
[ ! -f "${MODEL_PATH}Text-Embed.gguf" ] && curl -L "https://huggingface.co/nomic-ai/nomic-embed-text-v1.5-GGUF/resolve/main/nomic-embed-text-v1.5.Q4_K_M.gguf" -o "${MODEL_PATH}Text-Embed.gguf"

# Rerank
[ ! -f "${MODEL_PATH}Rerank.gguf" ] && curl -L "https://huggingface.co/ggml-org/Qwen3-Reranker-0.6B-Q8_0-GGUF/resolve/main/qwen3-reranker-0.6b-q8_0.gguf" -o "${MODEL_PATH}Rerank.gguf"

# ls "${MODEL_PATH}" -lh
# echo "- Model download complete"

