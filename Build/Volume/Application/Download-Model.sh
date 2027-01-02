#!/bin/bash

MODEL_PATH="/LLaMA.CPP/Model/"

MODEL_FILE=(
	"General"
	"General-MTP"
	"General-MMProj"
	"Autocomplete"
	"Autocomplete-MTP"
	"Text-Embed"
	"Rerank"
)

### Maintenance / Begin
# rm -f "${MODEL_PATH}Autocomplete.gguf"
### Maintenance / End

# Download models; retry multiple times to fix failed downloads
echo "- Downloading models; please wait..."

for ((MODEL_DOWNLOAD_ATTEMPT = 1; MODEL_DOWNLOAD_ATTEMPT <= 3; MODEL_DOWNLOAD_ATTEMPT++)); do
	# echo "  - Attempt: ${MODEL_DOWNLOAD_ATTEMPT}"

	# General
	[ ! -f "${MODEL_PATH}General.gguf" ] && curl -L "https://huggingface.co/unsloth/gemma-4-E4B-it-qat-GGUF/resolve/main/gemma-4-E4B-it-qat-UD-Q4_K_XL.gguf" -o "${MODEL_PATH}General.gguf"
	[ ! -f "${MODEL_PATH}General-MTP.gguf" ] && curl -L "https://huggingface.co/unsloth/gemma-4-E4B-it-qat-GGUF/resolve/main/mtp-gemma-4-E4B-it.gguf" -o "${MODEL_PATH}General-MTP.gguf"
	[ ! -f "${MODEL_PATH}General-MMProj.gguf" ] && curl -L "https://huggingface.co/unsloth/gemma-4-E4B-it-qat-GGUF/resolve/main/mmproj-F32.gguf" -o "${MODEL_PATH}General-MMProj.gguf"

	# Autocomplete
	[ ! -f "${MODEL_PATH}Autocomplete.gguf" ] && curl -L "https://huggingface.co/unsloth/gemma-4-E2B-it-qat-GGUF/resolve/main/gemma-4-E2B-it-qat-UD-Q4_K_XL.gguf" -o "${MODEL_PATH}Autocomplete.gguf"
	[ ! -f "${MODEL_PATH}Autocomplete-MTP.gguf" ] && curl -L "https://huggingface.co/unsloth/gemma-4-E2B-it-qat-GGUF/resolve/main/mtp-gemma-4-E2B-it.gguf" -o "${MODEL_PATH}Autocomplete-MTP.gguf"

	# Text-Embed
	[ ! -f "${MODEL_PATH}Text-Embed.gguf" ] && curl -L "https://huggingface.co/nomic-ai/nomic-embed-text-v1.5-GGUF/resolve/main/nomic-embed-text-v1.5.Q4_K_M.gguf" -o "${MODEL_PATH}Text-Embed.gguf"

	# Rerank
	[ ! -f "${MODEL_PATH}Rerank.gguf" ] && curl -L "https://huggingface.co/ggml-org/Qwen3-Reranker-0.6B-Q8_0-GGUF/resolve/main/qwen3-reranker-0.6b-q8_0.gguf" -o "${MODEL_PATH}Rerank.gguf"
done





# Verify model download
MODEL_FILE_COUNT_DOWNLOADED=0
MODEL_FILE_COUNT_MISSING=()

for MODEL in "${MODEL_FILE[@]}"; do
	if [ -f "${MODEL_PATH}${MODEL}.gguf" ]; then
		((MODEL_FILE_COUNT_DOWNLOADED++))
	else
		MODEL_FILE_COUNT_MISSING+=("${MODEL}")
	fi
done

# echo "- Download status: ${MODEL_FILE_COUNT_DOWNLOADED}/${#MODELS[@]} models"

if [ ${#MODEL_FILE_COUNT_MISSING[@]} -eq 0 ]; then
	echo "  - All models downloaded"
else
	echo "  - Failed"

	for MODEL in "${MODEL_FILE_COUNT_MISSING[@]}"; do
		echo "    - ${MODEL}"
	done

	echo "- At least one model download failed. Halting execution... Restart container to resume operation."
	tail -f /dev/null
fi





# ls "${MODEL_PATH}" -lh
# echo "- Model download complete"

