#!/bin/bash
# Makes a deploy package: bash tools/deploy/build.sh OUT_DIR LIVE_COMMIT [OLDER_LIVE_COMMIT...]
# LIVE_COMMIT is what the server runs now. Give several if you are not sure which one it is.
# Needs PHP and composer on the PATH (or in $PHP and $COMPOSER_PHAR).
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
OUT=$1; shift
[ -z "$(git status --porcelain)" ] || { echo "Commit your changes first."; exit 1; }
PHP=${PHP:-php}; COMPOSER_PHAR=${COMPOSER_PHAR:-$(command -v composer)}
W=$OUT/universalpos-deploy
[ ! -e "$W" ] || { echo "$W exists already"; exit 1; }
mkdir -p "$W/new"
skip='^(tests/|docs/|tools/|phpunit\.xml|readme|GO-LIVE\.md|\.git)'
: > "$W/paths"
for c in "$@"; do git diff --name-only --no-renames "$c" HEAD; done | sort -u | { grep -vE "$skip" || true; } > "$W/paths"
: > "$W/changed.txt"; : > "$W/deleted.txt"; : > "$W/expected.txt"
git ls-tree -r --name-only HEAD | sort > "$W/tree"
comm -12 "$W/paths" "$W/tree" > "$W/changed.txt"
comm -23 "$W/paths" "$W/tree" > "$W/deleted.txt"
# every state the server may be in: "<hash without CR> <path>", or "none <path>"
for c in "$@"; do
  git ls-tree -r --name-only "$c" | sort > "$W/old"
  comm -12 "$W/paths" "$W/old" > "$W/had"
  git archive "$c" --format=tar -- $(cat "$W/had") | { mkdir -p "$W/o"; tar xf - -C "$W/o"; }
  (cd "$W/o"; while read -r f; do echo "$(tr -d '\r' < "$f" | sha256sum | cut -d' ' -f1) $f"; done < "$W/had") >> "$W/expected.txt"
  comm -23 "$W/paths" "$W/old" | sed 's/^/none /' >> "$W/expected.txt"
  rm -rf "$W/o"
done
sort -u -o "$W/expected.txt" "$W/expected.txt"
git archive HEAD --format=tar -- $(cat "$W/changed.txt") | tar xf - -C "$W/new"
# packages without the development tools, built apart from the working copy
# VENDOR_TGZ=file takes them from an earlier package with the same composer.lock
if [ -n "${VENDOR_TGZ:-}" ]; then cp "$VENDOR_TGZ" "$W/vendor.tgz"; else
mkdir "$W/build"
git archive HEAD --format=tar | tar xf - -C "$W/build"
(cd "$W/build"; $PHP -d extension=sodium -d memory_limit=-1 "$COMPOSER_PHAR" install --no-dev --no-scripts --no-interaction --no-progress --quiet)
tar -czf "$W/vendor.tgz" --exclude=.git -C "$W/build" vendor
fi
rm -rf "$W/build" "$W/paths" "$W/tree" "$W/old" "$W/had"
cp tools/deploy/deploy.sh "$W/"
git rev-parse HEAD > "$W/version.txt"
tar -czf "$OUT/universalpos-deploy.tgz" -C "$OUT" universalpos-deploy
echo "Made $OUT/universalpos-deploy.tgz ($(wc -l < "$W/changed.txt") files, $(wc -l < "$W/deleted.txt") removed)"
