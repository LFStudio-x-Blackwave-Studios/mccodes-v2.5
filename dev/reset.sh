#!/usr/bin/env bash
# Fresh start: copy the game files (repo root) into dev/site and recreate the (tmpfs) database.
set -euo pipefail
cd "$(dirname "$0")"
# Isolation: COMPOSE_PROJECT_NAME, MCC_WEB_PORT, MCC_DB_PORT and MCC_SUBNET pick a separate stack (defaults: mcc25, 4567, 33067, 10.250.67.0/24)
. ./paypal-env.sh
# Game files are the repo root, minus our own folders
REPO=$(cd .. && pwd)
docker compose down -v >/dev/null 2>&1 || true
# the installer makes a 0700 folder owned by the web user, so clear the tree from inside a container
[ -d site ] && docker run --rm -v "$(pwd)/site:/x" mcc25-php:8.3 sh -c "rm -rf /x/* /x/.[!.]*" 
rm -rf site && mkdir site
tar -C "$REPO" --exclude=./.git --exclude=./.claude --exclude=./.github --exclude=./dev --exclude=./docs -cf - . | tar -C site -xf -
chmod -R a+rwX site
mkdir -p logs out && chmod 777 logs && rm -f logs/*.log
docker compose up -d   # builds the PHP image on first run
for i in $(seq 1 60); do docker compose exec -T db mysqladmin -uroot -prootpass1 ping 2>/dev/null | grep -q alive && break; sleep 2; done
echo "reset done"
