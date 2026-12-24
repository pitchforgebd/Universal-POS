#!/bin/bash
# Updates the live Universal POS. Run as root, from the unpacked package. Touches no other site.
#   bash deploy.sh check   only looks, changes nothing
#   bash deploy.sh         backs up, updates, and puts everything back if something fails
set -Eeuo pipefail # E: the undo below must also run when a step inside a function fails
APP=${APP:-/var/www/universalpos.softwarelumensofttech.xyz}
URL=${URL:-https://universalpos.softwarelumensofttech.xyz}
BACKUPS=${BACKUPS:-/root/backups}
HERE=$(cd "$(dirname "$0")" && pwd)
art() { podman exec -u universalpos universalpos php artisan "$@" </dev/null; }
cd "$APP"

# 1. The files on the server must be the ones this package was made for
bad=0
while read -r f; do
  now=none
  [ ! -f "$f" ] || now=$(tr -d '\r' < "$f" | sha256sum | cut -d' ' -f1)
  grep -qxF "$now $f" "$HERE/expected.txt" || { echo "NOT AS EXPECTED: $f"; bad=1; }
done < <(cut -d' ' -f2- "$HERE/expected.txt" | sort -u)
[ $bad = 0 ] || { echo "STOPPED: these files were changed on the server. Nothing was changed."; exit 1; }
free=$(df -Pk "$APP" | awk 'NR==2 {print $4}')
[ "$free" -gt 1500000 ] || { echo "STOPPED: less than 1.5 GB free."; exit 1; }
art --version
echo "Check passed."
[ "${1:-}" != check ] || exit 0

# 2. Backup: code, packages, database
B=$BACKUPS/universalpos-$(date +%Y%m%d-%H%M%S)
mkdir -p "$B"; chmod 700 "$B"
cat "$HERE/changed.txt" "$HERE/deleted.txt" | while read -r f; do [ ! -f "$f" ] || echo "$f"; done > "$B/had.txt"
tar -czf "$B/code-before.tgz" -T "$B/had.txt"
val() { sed -n "s/^$1=//p" .env | tail -1 | tr -d '"\r' | sed "s/^'//;s/'\$//"; }
MYSQL_PWD=$(val DB_PASSWORD) mysqldump --single-transaction --no-tablespaces -h "$(val DB_HOST)" -P "$(val DB_PORT)" -u "$(val DB_USERNAME)" "$(val DB_DATABASE)" | gzip > "$B/db.sql.gz"
[ "$(stat -c %s "$B/db.sql.gz")" -gt 10000 ] || { echo "STOPPED: the database backup is too small. Nothing was changed."; exit 1; }
echo "Backup: $B"

had_config=0; had_routes=0
[ ! -f bootstrap/cache/config.php ] || had_config=1
! ls bootstrap/cache/routes-*.php >/dev/null 2>&1 || had_routes=1
refresh() {
  # these name the packages, so they must match the vendor folder
  rm -f bootstrap/cache/packages.php bootstrap/cache/services.php bootstrap/cache/config.php bootstrap/cache/routes-*.php
  art package:discover >/dev/null
  art view:clear >/dev/null
  if [ $had_config = 1 ]; then art config:cache >/dev/null; fi
  if [ $had_routes = 1 ]; then art route:cache >/dev/null; fi
  podman restart universalpos >/dev/null
  sleep 5
}
exec 3>&1 # the failing step may have its output switched off
undo() {
  trap - ERR
  set +e
  exec 1>&3
  echo "FAILED: putting the old version back"
  while read -r f; do grep -qxF "$f" "$B/had.txt" || rm -f -- "$f"; done < "$HERE/changed.txt"
  tar -xzpf "$B/code-before.tgz" -C "$APP"
  if [ -d vendor.old ]; then rm -rf vendor; mv vendor.old vendor; fi
  rm -rf vendor.new
  refresh
  art up
  echo "The old version is back. New database columns were left in place; they do no harm. Backup: $B"
  exit 1
}

# 3. Unpack the packages first, so the site is down for seconds only
rm -rf vendor.new; mkdir vendor.new
tar -xzf "$HERE/vendor.tgz" -C vendor.new --strip-components=1 --no-same-owner
chown -R --reference=vendor vendor.new

trap undo ERR
art down --retry=30 || true
while read -r f; do
  if [ -f "$f" ]; then
    cat "$HERE/new/$f" > "$f" # keeps owner and mode
  else
    d=$(dirname "$f"); top=$d
    while [ ! -d "$top" ]; do top=$(dirname "$top"); done
    mkdir -p "$d"
    cp "$HERE/new/$f" "$f"; chmod --reference=composer.json "$f"; chown --reference=composer.json "$f"
    while [ "$d" != "$top" ] && [ "$d" != . ]; do chown --reference="$top" "$d"; chmod --reference="$top" "$d"; d=$(dirname "$d"); done
  fi
done < "$HERE/changed.txt"
while read -r f; do rm -f -- "$f"; done < "$HERE/deleted.txt"
rm -rf vendor.old; mv vendor vendor.old; mv vendor.new vendor
refresh
art migrate --force
# old backups were kept where anyone could open them
if ls public/uploads/UltimatePOS/*.zip >/dev/null 2>&1; then
  for d in storage/app/private storage/app/private/UltimatePOS; do [ -d $d ] || { mkdir $d; chown --reference=storage/app $d; chmod --reference=storage/app $d; }; done
  mv public/uploads/UltimatePOS/*.zip storage/app/private/UltimatePOS/
  echo "Old backups moved out of the public folder."
fi
[ -f storage/oauth-private.key ] || art passport:keys
art up
code=000
for i in 1 2 3 4 5 6; do
  code=$(curl -s -m 20 -o /dev/null -w '%{http_code}' "$URL/login" || true)
  [ "$code" != 200 ] || break
  sleep 5
done
echo "login page: $code"
[ "$code" = 200 ] || undo
trap - ERR
rm -rf vendor.old
echo "DONE: now at $(cut -c1-7 "$HERE/version.txt"). Backup: $B"
echo "Stored text with scripts in it, if any:"
art pos:find-scripts || true
