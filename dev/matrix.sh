#!/usr/bin/env bash
# Runs run_all.sh across DB engines and SQL modes; keeps each run's outputs in out/matrix/<name>/
cd "$(dirname "$0")"
for combo in "mysql:8.0 loose" "mysql:8.0 strict" "mariadb:10.11 loose" "mariadb:10.11 strict" "mariadb:10.6 loose"; do
  set -- $combo; name="${1//[:.]/-}-$2"
  echo "=== $name $(date +%T)"
  DB_IMAGE=$1 SQL_MODE=$2 ./run_all.sh > "out/run-$name.log" 2>&1
  mkdir -p "out/matrix/$name" && cp out/verify-*.json "out/matrix/$name/" 2>/dev/null; cp -r out/crawl-seeded "out/matrix/$name/" 2>/dev/null
  cp logs/php_errors.log "out/matrix/$name/php_errors.log" 2>/dev/null
  grep -E "passed|FAIL" "out/run-$name.log"
done
echo "=== matrix done $(date +%T)"
