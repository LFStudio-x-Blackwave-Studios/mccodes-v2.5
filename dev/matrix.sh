#!/usr/bin/env bash
# Runs run_all.sh across DB engines and SQL modes; keeps each run's outputs in out/matrix/<name>/
# Honours the same isolation variables as run_all.sh (COMPOSE_PROJECT_NAME, MCC_WEB_PORT, MCC_DB_PORT, MCC_SUBNET, MCC_PAYPAL_MOCK).
cd "$(dirname "$0")"
for combo in "mysql:8.0 loose" "mysql:8.0 strict" "mariadb:10.11 loose" "mariadb:10.11 strict" "mariadb:10.6 loose" "mariadb:10.6 strict"; do
  set -- $combo; name="${1//[:.]/-}-$2"
  echo "=== $name $(date +%T)"
  DB_IMAGE=$1 SQL_MODE=$2 ./run_all.sh > "out/run-$name.log" 2>&1
  mkdir -p "out/matrix/$name" && cp out/verify-*.json out/summary.txt "out/matrix/$name/" 2>/dev/null; cp -r out/crawl-seeded "out/matrix/$name/" 2>/dev/null
  cp logs/php_errors.log "out/matrix/$name/php_errors.log" 2>/dev/null
  grep -E "passed|^FAIL|^TOTAL" "out/run-$name.log"
done
echo "=== matrix done $(date +%T)"
