#!/usr/bin/env bash
# Runs the upstream web installer exactly as a person would: GET diagnostics, GET config form, POST the form.
set -euo pipefail
cd "$(dirname "$0")"
B=${MCC_BASE:-http://127.0.0.1:${MCC_WEB_PORT:-4567}}
[ -f test-accounts.env ] || { echo "ADMIN_USER=mccadmin"; echo "ADMIN_PASS=$(openssl rand -hex 8)"; } > test-accounts.env
. ./test-accounts.env
# The web container can take a moment to answer after it starts: wait for it, so curl doesn't end the script silently
for i in $(seq 1 60); do
  [ "$(curl -s -o /dev/null -w '%{http_code}' "$B/" || true)" != 000 ] && break
  sleep 1
done
J=$(mktemp)
mkdir -p out
curl -s -c "$J" -b "$J" "$B/installer.php" > out/01-diagnostics.html
curl -s -c "$J" -b "$J" "$B/installer.php?code=config" > out/02-config.html
curl -s -c "$J" -b "$J" "$B/installer.php?code=install" \
  --data-urlencode driver=mysqli --data-urlencode hostname=db --data-urlencode username=root \
  --data-urlencode password=rootpass1 --data-urlencode database=mccv2 --data-urlencode sqlname=mccodes \
  --data-urlencode install_file=installer_archive --data-urlencode money=Money --data-urlencode crystals=Crystals \
  --data-urlencode demo=Yes --data-urlencode register=Yes --data-urlencode 'currsymb=&#163;' --data-urlencode currcode=GBP \
  --data-urlencode famchoice=House --data-urlencode fam1=Ember --data-urlencode fam2=Tide --data-urlencode fam3=Stone --data-urlencode fam4=Gale \
  --data-urlencode 'game_name=MCC25 Local' --data-urlencode game_owner=Blackwave --data-urlencode 'game_description=Local test install' \
  --data-urlencode paypal=paypal@example.test --data-urlencode "a_username=$ADMIN_USER" --data-urlencode "a_password=$ADMIN_PASS" \
  --data-urlencode "a_cpassword=$ADMIN_PASS" --data-urlencode a_email=admin@example.test --data-urlencode gender=Male > out/03-install.html
rm -f "$J"
echo "install posted"
