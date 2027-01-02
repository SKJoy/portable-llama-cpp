#!/bin/bash

source /Application/Initialize-Environment.sh
bash /Application/Download-Model.sh
bash /Application/Generate-Self-signed-SSL.sh
bash /Application/Map-Bearer-token-for-NginX.sh
bash /Application/Update-LLaMA.CPP-Model-INI.sh
bash /Application/Start-NetBird.sh &

echo " "
echo "==============[ SYSTEM STARTED ]=============="
echo " "



# Tianji event message
[ -n "$TIANJI_FEED_URL" ] && curl -fsS -o /dev/null -X POST ${TIANJI_FEED_URL} -H "Content-Type: application/json" -d "{
    \"eventName\": \"Portable LLaMA.CPP\",
    \"eventContent\": \"🟢 Portable LLaMA.CPP starting...\",
    \"important\": true, \"tags\": [${TIANJI_FEED_TAG}], \"source\": \"${TIANJI_FEED_SOURCE}\"
}"



supervisord -n -c /etc/supervisord.conf
# tail -f /dev/null




# Tianji event message
[ -n "$TIANJI_FEED_URL" ] && curl -fsS -o /dev/null -X POST ${TIANJI_FEED_URL} -H "Content-Type: application/json" -d "{
    \"eventName\": \"Portable LLaMA.CPP\",
    \"eventContent\": \"🔴 Portable LLaMA.CPP stopped\",
    \"important\": true, \"tags\": [${TIANJI_FEED_TAG}], \"source\": \"${TIANJI_FEED_SOURCE}\"
}"
