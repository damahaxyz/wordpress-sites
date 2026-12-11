#!/usr/bin/env bash
set -Eeuo pipefail

site=${1:?Usage: bash scripts-ai/migrate-seo-control-path.sh MAIN_SITE_URL PACKAGE.zip}
archive=${2:?Supply the SEO Control 1.4.1 release ZIP path}
scripts=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)
helper=$scripts-ai/container/seo-control-path-migration.php

[[ "$site" =~ ^https?://[a-zA-Z0-9.-]+(:[0-9]+)?/?$ && -f compose.yaml && -f "$helper" ]]
python3 - "$archive" <<'PY'
import hashlib
import re
import sys
import zipfile
from pathlib import Path

archive = Path(sys.argv[1])
digest, basename = archive.with_suffix(".zip.sha256").read_text().split()
if basename != archive.name or hashlib.sha256(archive.read_bytes()).hexdigest() != digest:
    raise SystemExit("Release checksum mismatch")
with zipfile.ZipFile(archive) as package:
    names = package.namelist()
    if "seo-control/seo-control.php" not in names or any(
        not re.fullmatch(r"seo-control/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_.-]+", name)
        or name.rsplit("/", 1)[-1] in {".", ".."}
        for name in names
    ):
        raise SystemExit("Unexpected path in release ZIP")
    if package.testzip():
        raise SystemExit("Damaged release ZIP")
PY

umask 077
mkdir -p runtime/backups
lock=
if command -v flock >/dev/null; then
    exec 9>runtime/.seo-control-deploy.lock
    flock -n 9
else
    lock=runtime/.seo-control-path-lock
    mkdir "$lock"
fi
backup=
stage=
ready=0
transition=0
dc=(docker compose)
plugins=/var/www/html/wp-content/plugins

check() {
    "${dc[@]}" exec -T --user www-data wordpress php "$stage/seo-control-path-migration.php" "$1" "${2:-$site}" "$stage/before.json" </dev/null
}

restore_legacy() {
    "${dc[@]}" exec -T wordpress sh -ec 'if [ -d "$1/retired" ]; then mv "$1/retired" "$2/sitemap-control"; fi' sh "$stage" "$plugins" || return
    check rollback || return
    "${dc[@]}" exec -T wordpress sh -s -- "$stage" "$plugins" <<'SH' || return
set -eu
stage=$1
legacy=$2/sitemap-control/sitemap-control.php
install -m 0644 -o www-data -g www-data "$stage/prior/sitemap-control/sitemap-control.php" "$legacy.restore"
mv -f "$legacy.restore" "$legacy"
SH
    sleep 3
    "${dc[@]}" exec -T wordpress mv "$plugins/seo-control" "$stage/failed" || return
    check purge || return
    check snapshot > "$backup/rollback.json" || return
    cmp "$backup/before.json" "$backup/rollback.json"
}

finish() {
    status=$?
    trap - EXIT
    if (( status != 0 && transition )); then
        if restore_legacy; then
            echo 'Previous plugin path and activation restored.' >&2
        else
            echo "Rollback failed. Use backup $backup and container stage $stage." >&2
            [[ -z "$lock" ]] || rmdir "$lock"
            exit "$status"
        fi
    elif (( status != 0 && ready )); then
        "${dc[@]}" exec -T wordpress mv "$plugins/seo-control" "$stage/failed" || true
    fi
    [[ -z "$stage" ]] || "${dc[@]}" exec -T wordpress rm -rf -- "$stage" || true
    [[ -z "$lock" ]] || rmdir "$lock"
    exit "$status"
}
trap finish EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

backup=$(mktemp -d "$PWD/runtime/backups/seo-control-path.XXXXXX")
printf 'Backup directory: %s\n' "$backup"
"${dc[@]}" exec -T wordpress sh -ec 'test -f "$1/sitemap-control/sitemap-control.php"; test ! -e "$1/seo-control"' sh "$plugins"
stage=$("${dc[@]}" exec -T wordpress mktemp -d /tmp/seo-control-path.XXXXXX)
"${dc[@]}" exec -T wordpress chmod 0755 "$stage"
"${dc[@]}" exec -T wordpress tar -czf - -C "$plugins" sitemap-control > "$backup/previous-plugin.tar.gz"
tar -tzf "$backup/previous-plugin.tar.gz" > "$backup/previous-plugin.list"
"${dc[@]}" cp "$archive" "wordpress:$stage/release.zip"
"${dc[@]}" cp "$helper" "wordpress:$stage/seo-control-path-migration.php"
"${dc[@]}" cp "$backup/previous-plugin.tar.gz" "wordpress:$stage/previous-plugin.tar.gz"
"${dc[@]}" exec -T wordpress chmod 0644 "$stage/seo-control-path-migration.php"
check snapshot > "$backup/before.json"
"${dc[@]}" cp "$backup/before.json" "wordpress:$stage/before.json"

"${dc[@]}" exec -T wordpress sh -s -- "$stage" "$plugins" <<'SH'
set -eu
stage=$1
plugins=$2
cd "$stage"
chmod 0644 before.json
mkdir prior
tar -xzf previous-plugin.tar.gz -C prior
php -r '
$zip = new ZipArchive();
if ($zip->open("release.zip") !== true || !$zip->extractTo(".")) { throw new RuntimeException("Cannot extract release ZIP"); }'
for file in seo-control/*.php seo-control/includes/*.php; do php -l "$file"; done
chown -R www-data:www-data seo-control
chmod -R u=rwX,go=rX seo-control
test ! -e "$plugins/seo-control"
mv seo-control "$plugins/seo-control"
SH
ready=1

"${dc[@]}" exec -T wordpress cmp "$plugins/sitemap-control/sitemap-control.php" "$stage/prior/sitemap-control/sitemap-control.php"
transition=1
"${dc[@]}" exec -T wordpress sh -s -- "$plugins" <<'SH'
set -eu
legacy=$1/sitemap-control/sitemap-control.php
cat > "$legacy.next" <<'PHP'
<?php
/** Plugin Name: SEO Control (path migration) */
defined('ABSPATH') || exit;
require_once dirname(__DIR__) . '/seo-control/seo-control.php';
PHP
php -l "$legacy.next"
chown www-data:www-data "$legacy.next"
chmod 0644 "$legacy.next"
mv -f "$legacy.next" "$legacy"
SH
check apply
check verify
sleep 3
"${dc[@]}" exec -T wordpress mv "$plugins/sitemap-control" "$stage/retired"
check verify
python3 - "$backup/before.json" <<'PY' > "$backup/sites.txt"
import json
import sys
with open(sys.argv[1]) as data:
    for site in json.load(data)["sites"].values():
        print(site["url"])
PY
while IFS= read -r target; do
    check verify-site "$target"
done < "$backup/sites.txt"
check purge
check snapshot > "$backup/after.json"
"${dc[@]}" exec -T wordpress sh -ec 'test ! -e "$1/sitemap-control"; test -f "$1/seo-control/seo-control.php"' sh "$plugins"
ready=0
transition=0
printf 'Migrated to seo-control/seo-control.php.\n'
