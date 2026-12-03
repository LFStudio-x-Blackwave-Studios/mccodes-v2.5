#!/usr/bin/env bash
# Full pass from nothing: fresh copy + DB, web installer, imagelog via the staff upgrader, then the checks.
# SQL_MODE=strict keeps MySQL 8's default; anything else sets the shared-hosting style NO_ENGINE_SUBSTITUTION.
set -euo pipefail
cd "$(dirname "$0")"
./reset.sh
if [ "${SQL_MODE:-loose}" != strict ]; then
  docker compose exec -T db mysql -uroot -prootpass1 -e "SET GLOBAL sql_mode='NO_ENGINE_SUBSTITUTION'" 2>/dev/null
fi
./install.sh
# As shipped, v2.5 needed upgrade/imagelog.sql run through the staff upgrader here (K4); the fix puts it in sql/mccodes.sql.
python3 -I verify_seed.py
[ -f verify_play.py ] && python3 -I verify_play.py || true
python3 -I crawl.py site "out/crawl-seeded" 2000 || true
