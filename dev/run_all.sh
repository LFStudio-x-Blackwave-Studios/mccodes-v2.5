#!/usr/bin/env bash
# Full pass from nothing: fresh copy + DB, web installer, imagelog via the staff upgrader, then the checks.
# SQL_MODE=strict keeps MySQL 8's default; anything else sets the shared-hosting style NO_ENGINE_SUBSTITUTION.
# Isolation: COMPOSE_PROJECT_NAME, MCC_WEB_PORT, MCC_DB_PORT, MCC_SUBNET (see reset.sh). MCC_PAYPAL_MOCK=1 adds the fake PayPal.
set -euo pipefail
cd "$(dirname "$0")"
. ./paypal-env.sh
./reset.sh
rm -f out/verify-*.json out/summary.txt
if [ "${SQL_MODE:-loose}" != strict ]; then
  docker compose exec -T db mysql -uroot -prootpass1 -e "SET GLOBAL sql_mode='NO_ENGINE_SUBSTITUTION'" 2>/dev/null
fi
./install.sh
# The checks make many demo accounts from one address; lift the per-IP daily limit (default 3) for the run.
docker compose exec -T db mysql -uroot -prootpass1 mccv2 -e "UPDATE settings SET conf_value='1000' WHERE conf_name='demo_ip_limit'" 2>/dev/null
# As shipped, v2.5 needed upgrade/imagelog.sql run through the staff upgrader here (K4); the fix puts it in sql/mccodes.sql.
python3 -I verify_seed.py
[ -f verify_play.py ] && python3 -I verify_play.py || true
# Extended checks (docs/verification-extended.md). Each writes out/verify-<name>.json.
# verify_crons.py switches the game to real-crontab mode, so it runs last and switches it back.
for v in verify_accounts.py verify_social.py verify_economy.py verify_staff.py verify_crons.py; do
  [ -f "$v" ] && python3 -I "$v" || true
done
# Security regression checks (docs/security-fixes/), one script per fix group, then the follow-up checks.
for v in verify_sec_*.py verify_sec2_*.py verify_followups.py; do
  [ -f "$v" ] && python3 -I "$v" || true
done
# Second-audit checks (docs/security-fixes/audit2-*.md), one script per fix group.
for v in verify_sec2_*.py; do
  [ -f "$v" ] && python3 -I "$v" || true
done
# Second-audit regression checks, one script per fix group.
for v in verify_sec2_*.py; do
  [ -f "$v" ] && python3 -I "$v" || true
done
python3 -I crawl.py site "out/crawl-seeded" 2000 || true
python3 -I summary.py || true
