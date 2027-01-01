#!/bin/bash

# Browsers may HARD FAIL for duration over 398 days
# CN = "*" is okay to cover any single level domain

DURATION=397
FILE_PATH="/SSL/"
KEY_FILE="${FILE_PATH}key.pem"
CERTIFICATE_FILE="${FILE_PATH}certificate.pem"
SSL_DOMAIN="*"

# Generate certificate ONLY IF not exists
[ ! -f "${KEY_FILE}" ] && openssl req -x509 -nodes -days ${DURATION} -newkey rsa:4096 \
  -keyout "${KEY_FILE}" \
  -out "${CERTIFICATE_FILE}" \
  -subj "/CN=${SSL_DOMAIN}/O=Local" \
  -addext "subjectAltName=DNS:${SSL_DOMAIN},DNS:*.${SSL_DOMAIN},DNS:*.*.${SSL_DOMAIN},DNS:localhost,IP:127.0.0.1"

# ls /SSL -lh
echo "- Self signed SSL certificate generated (existing preserved)"
echo "  - Domain      = ${SSL_DOMAIN}"
echo "  - Duration    = ${DURATION}"
echo "  - Key         = ${KEY_FILE}"
echo "  - Certificate = ${CERTIFICATE_FILE}"
