#!/bin/bash

# echo " "
# echo "- NetBird"
# echo "  - Management URL: ${NETBIRD_MANAGEMENT_URL}"
# echo "  - Setup key: ${NETBIRD_SETUP_KEY}"
# echo " "

# Wait till NetBird Daemon is available
for _ in $(seq 1 30); do
  if netbird status >/dev/null 2>&1; then
    break
  fi

  sleep 0.5
done

# First time setup and connect
# NetBird daemon will automatically connect to existing profile.
[ -n "$NETBIRD_MANAGEMENT_URL" ] && [ -n "$NETBIRD_SETUP_KEY" ] && netbird up \
    --management-url ${NETBIRD_MANAGEMENT_URL} \
    --setup-key ${NETBIRD_SETUP_KEY} \
    --hostname ${NETBIRD_HOSTNAME}


