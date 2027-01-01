#!/bin/bash

cp -f /Default/etc/nginx/http.d/default.conf /etc/nginx/http.d/default.conf

# 1. Format comma-separated keys into tab-indented, value-mapped lines
FORMATTED=$(echo "${AUTHENTICATION_TOKEN}" | awk -F',' '{for(i=1; i<=NF; i++) printf "    \"%s\" 1;\n", $i}')

# 2. Replace placeholder in-place using sed
sed -i "/%AUTHENTICATION_TOKEN%/ {
    r /dev/stdin
    d
}" "/etc/nginx/http.d/default.conf" <<< "$FORMATTED"

# cat "/etc/nginx/http.d/default.conf"

echo "- Bearer authentication token mapped"
