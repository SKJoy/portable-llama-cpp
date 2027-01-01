#!/bin/bash

# Compile INI file from templates
LLAMA_CPP_PATH="/LLaMA.CPP/"
LLAMA_CPP_CONFIGURATION_PATH="${LLAMA_CPP_PATH}Configuration/"

MODEL_INI_TEMPLATE_PATH="${LLAMA_CPP_CONFIGURATION_PATH}Model/"
MODEL_INI_FILE="${LLAMA_CPP_PATH}Model.ini"

cp -rn /Default${LLAMA_CPP_CONFIGURATION_PATH}* ${LLAMA_CPP_CONFIGURATION_PATH}
rm -f ${MODEL_INI_FILE}

echo "; Model configuration compiled by PLC" >> "${MODEL_INI_FILE}"
echo "; - https://github.com/ggml-org/llama.cpp/blob/master/tools/server/README.md" >> "${MODEL_INI_FILE}"
echo "; - %VARIABLE% variables are automatically expanded" >> "${MODEL_INI_FILE}"
echo "; - Delete everything inside Configuration folder to reset to default" >> "${MODEL_INI_FILE}"
echo " " >> "${MODEL_INI_FILE}"
echo "version = 1" >> "${MODEL_INI_FILE}"
echo " " >> "${MODEL_INI_FILE}"

echo "; Global server settings applied to all models" >> "${MODEL_INI_FILE}"
echo "[*]" >> "${MODEL_INI_FILE}"
cat "${MODEL_INI_TEMPLATE_PATH}Common.ini" >> "${MODEL_INI_FILE}"
echo " " >> "${MODEL_INI_FILE}"

echo "[General]" >> "${MODEL_INI_FILE}"
echo "model = %MODEL_PATH%General.gguf" >> "${MODEL_INI_FILE}"
cat "${MODEL_INI_TEMPLATE_PATH}General.ini" >> "${MODEL_INI_FILE}"
echo " " >> "${MODEL_INI_FILE}"

echo "[Text-Embed]" >> "${MODEL_INI_FILE}"
echo "model = %MODEL_PATH%Text-Embed.gguf" >> "${MODEL_INI_FILE}"
echo "embedding = true" >> "${MODEL_INI_FILE}"
cat "${MODEL_INI_TEMPLATE_PATH}Text-Embed.ini" >> "${MODEL_INI_FILE}"
echo " " >> "${MODEL_INI_FILE}"

echo "[Rerank]" >> "${MODEL_INI_FILE}"
echo "model = %MODEL_PATH%Rerank.gguf" >> "${MODEL_INI_FILE}"
echo "reranking = true" >> "${MODEL_INI_FILE}"
cat "${MODEL_INI_TEMPLATE_PATH}Rerank.ini" >> "${MODEL_INI_FILE}"
echo " " >> "${MODEL_INI_FILE}"

echo "[Autocomplete]" >> "${MODEL_INI_FILE}"
echo "model = %MODEL_PATH%Autocomplete.gguf" >> "${MODEL_INI_FILE}"
cat "${MODEL_INI_TEMPLATE_PATH}Autocomplete.ini" >> "${MODEL_INI_FILE}"
echo " " >> "${MODEL_INI_FILE}"

# Replace variables
LLM_AUTOCOMPLETE_CONTEXT_SIZE=$((4096 * LLM_PARALLEL_CHAT))
LLM_TEXT_EMBED_CONTEXT_SIZE=$((8192 * LLM_PARALLEL_CHAT))
LLM_RERANK_CONTEXT_SIZE=$((4096 * LLM_PARALLEL_CHAT))

# LLaMA.CPP configuration
sed -i "s|%IDLE_TIMEOUT%|${LLM_IDLE_TIMEOUT}|g" "${MODEL_INI_FILE}"
sed -i "s|%MIN_P%|${LLM_MIN_P}|g" "${MODEL_INI_FILE}"
sed -i "s|%OUTPUT_TOKEN%|${LLM_OUTPUT_TOKEN}|g" "${MODEL_INI_FILE}"
sed -i "s|%PARALLEL_CHAT%|${LLM_PARALLEL_CHAT}|g" "${MODEL_INI_FILE}"
sed -i "s|%TEMPERATURE%|${LLM_TEMPERATURE}|g" "${MODEL_INI_FILE}"
sed -i "s|%THREAD%|${LLM_THREAD}|g" "${MODEL_INI_FILE}"
sed -i "s|%TOP_K%|${LLM_TOP_K}|g" "${MODEL_INI_FILE}"
sed -i "s|%TOP_P%|${LLM_TOP_P}|g" "${MODEL_INI_FILE}"

# Context size
sed -i "s|%CONTEXT_SIZE%|${LLM_CONTEXT_SIZE}|g" "${MODEL_INI_FILE}"
sed -i "s|%AUTOCOMPLETE_CONTEXT_SIZE%|${LLM_AUTOCOMPLETE_CONTEXT_SIZE}|g" "${MODEL_INI_FILE}"
sed -i "s|%TEXT_EMBED_CONTEXT_SIZE%|${LLM_TEXT_EMBED_CONTEXT_SIZE}|g" "${MODEL_INI_FILE}"
sed -i "s|%RERANK_CONTEXT_SIZE%|${LLM_RERANK_CONTEXT_SIZE}|g" "${MODEL_INI_FILE}"

# Other
sed -i "s|%MODEL_PATH%|/LLaMA.CPP/Model/|g" "${MODEL_INI_FILE}"

# cat "${MODEL_INI_FILE}"
echo "- Model configuration updated"
