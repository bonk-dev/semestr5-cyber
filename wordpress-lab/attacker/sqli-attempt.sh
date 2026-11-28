#!/bin/bash

# próba sqli
TARGET="http://nginx"

ip addr add 10.11.4.253/16 dev eth0 2>/dev/null

echo "[*] cel: $TARGET (przez nginx + CrowdSec)"

echo "[*] payload: ' OR '1'='1"
for i in $(seq 5); do
    curl -s -G -w "%{http_code}\n" --interface 10.11.4.253 -o /dev/null \
        --data-urlencode "id=$i' OR '1'='1" \
        "$TARGET/example"
done

echo koniec ataku
