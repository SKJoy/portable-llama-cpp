#!/bin/bash

cp -rn /Default/* /




[ -n "$TIANJI_BASE_URL" ] && [ -n "$TIANJI_FEED_SIGNATURE" ] && TIANJI_FEED_URL="${TIANJI_BASE_URL}/open/feed/${TIANJI_FEED_SIGNATURE}/send"
export TIANJI_FEED_URL

# echo " "
# echo "- Tianji feed URL: ${TIANJI_FEED_URL}"
# echo " "




echo "- Environment initialized"
