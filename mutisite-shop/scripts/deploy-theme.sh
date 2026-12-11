#!/usr/bin/env bash
set -Eeuo pipefail

usage() {
    cat <<'USAGE'
Usage: scripts/deploy-theme.sh [--dry-run] THEME_SLUG

Publish theme/THEME_SLUG to the production WordPress themes directory.
--dry-run checks the destination and lists the sites that use the theme.

Overrides:
  MUTISITE_DEPLOY_HOST         root@mutisite-shop
  MUTISITE_DEPLOY_PROJECT_DIR  /root/wordpress-sites/mutisite-shop
  MUTISITE_DEPLOY_NETWORK_URL  https://www.courtvoro.com
USAGE
}

mode=deploy
case "${1:-}" in
    --help|-h) usage; exit 0 ;;
    --dry-run) mode=preview; shift ;;
esac
if [[ $# != 1 || ! $1 =~ ^[a-z0-9][a-z0-9_-]*$ ]]; then
    usage >&2
    exit 2
fi
theme=$1
repo=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd -P)
source_dir="$repo/theme/$theme"
host=${MUTISITE_DEPLOY_HOST:-root@mutisite-shop}
project=${MUTISITE_DEPLOY_PROJECT_DIR:-/root/wordpress-sites/mutisite-shop}
network=${MUTISITE_DEPLOY_NETWORK_URL:-https://www.courtvoro.com}
[[ -d "$source_dir" && ! -L "$source_dir" && -f "$source_dir/style.css" ]] || {
    printf 'Theme directory with style.css required: %s\n' "$source_dir" >&2
    exit 1
}
special=$(find "$source_dir" ! -type f ! -type d -print)
if [[ -n "$special" ]]; then
    printf 'Theme contains links or special files:\n%s\n' "$special" >&2
    exit 1
fi

worker=$(cat <<'BASH'
set -Eeuo pipefail
umask 077
project=$1
network=$2
slug=$3
mode=$4
[[ $slug =~ ^[a-z0-9][a-z0-9_-]*$ ]]
cd -- "$project"
container=$(docker compose ps -q wordpress </dev/null)
test -n "$container"
volume=$(docker inspect --format '{{range .Mounts}}{{if eq .Destination "/var/www/html"}}{{.Source}}{{end}}{{end}}' "$container" </dev/null)
test -n "$volume"
themes="$volume/wp-content/themes"
live="$themes/$slug"
test -d "$themes"
if [[ -L "$live" || ( -e "$live" && ! -d "$live" ) ]]; then
    printf 'Unexpected theme path: %s\n' "$live" >&2
    exit 1
fi

wp_state() {
    docker compose exec -T wordpress php -f /dev/stdin -- "$network" "$slug" "$1" <<'PHP'
<?php
require '/var/www/html/wp-load.php';
[$network, $slug, $mode] = array_slice($argv, 1);
if (wp_get_environment_type() !== 'production' || untrailingslashit(get_home_url(get_main_site_id())) !== untrailingslashit($network)) {
    throw new RuntimeException('This is not the configured production WordPress network.');
}
$theme = wp_get_theme($slug);
if ($mode !== 'inspect') {
    $theme->cache_delete();
    $theme = wp_get_theme($slug);
}
if ($mode === 'verify') {
    if (!$theme->exists() || $theme->get_stylesheet_directory() !== WP_CONTENT_DIR . '/themes/' . $slug) {
        throw new RuntimeException('WordPress did not resolve the published theme directory.');
    }
    if ($theme->errors()) {
        throw new RuntimeException($theme->errors()->get_error_message());
    }
}
$sites = [];
foreach (get_sites(['number' => 0, 'network_id' => get_current_network_id()]) as $site) {
    switch_to_blog((int) $site->blog_id);
    try {
        if (get_stylesheet() !== $slug && get_template() !== $slug) {
            continue;
        }
        if ($mode !== 'inspect' && class_exists(\MutisiteShop\PageCache\Page_Cache::class)) {
            $result = \MutisiteShop\PageCache\Page_Cache::instance()->purge(false, 'Theme files changed: ' . $slug);
            if (is_wp_error($result)) {
                throw new RuntimeException($result->get_error_message());
            }
        }
        $pages = [];
        if (function_exists('wc_get_page_id')) {
            foreach (['shop', 'cart', 'checkout', 'myaccount'] as $name) {
                $id = wc_get_page_id($name);
                $page = $id > 0 ? get_post($id) : null;
                $shortcode = $name === 'myaccount' ? 'woocommerce_my_account' : 'woocommerce_' . $name;
                $pages[$name] = $page ? [
                    'id' => $page->ID,
                    'rendering' => has_block('woocommerce/' . $name, $page) ? 'block' :
                        (has_shortcode($page->post_content, $shortcode) ? 'shortcode' : 'native'),
                ] : null;
            }
        }
        $sites[(int) $site->blog_id] = [
            'url' => home_url('/'),
            'stylesheet' => get_stylesheet(),
            'template' => get_template(),
            'pages' => $pages,
        ];
    } finally {
        restore_current_blog();
    }
}
echo wp_json_encode([
    'slug' => $slug,
    'installed_version' => $theme->exists() ? $theme->get('Version') : null,
    'wordpress' => get_bloginfo('version'),
    'woocommerce' => defined('WC_VERSION') ? WC_VERSION : null,
    'affected_sites' => $sites,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
PHP
}

if [[ $mode == preview ]]; then
    wp_state inspect
    exit
fi

exec 9>/run/lock/mutisite-shop-courtvoro-release.lock
flock -n 9 || { echo 'Another theme release is running.' >&2; exit 1; }
before=$(wp_state inspect)
mkdir -p -- backups
backup=$(mktemp -d "$PWD/backups/theme-$slug.XXXXXXXX")
printf '%s\n' "$before" | tee "$backup/before.json" >&2
had_theme=0
if [[ -d "$live" ]]; then
    had_theme=1
    tar -czf "$backup/previous-theme.tar.gz" -C "$themes" -- "$slug"
    tar -tzf "$backup/previous-theme.tar.gz" >/dev/null
fi
stage=$(mktemp -d "$themes/.$slug-release.XXXXXXXX")
stage_inode=$(stat -c '%d:%i' -- "$stage")
committed=0

rename_theme() {
    python3 - "$1" "$2" "$3" <<'PY'
import ctypes
import os
import sys

source, dest, operation = sys.argv[1:]
rename = ctypes.CDLL(None, use_errno=True).renameat2
rename.argtypes = (ctypes.c_int, ctypes.c_char_p, ctypes.c_int, ctypes.c_char_p, ctypes.c_uint)
rename.restype = ctypes.c_int
at_cwd = -100
flags = {"no-replace": 1, "exchange": 2}[operation]
if rename(at_cwd, os.fsencode(source), at_cwd, os.fsencode(dest), flags):
    error = ctypes.get_errno()
    raise OSError(error, os.strerror(error), dest)
PY
}

cleanup() {
    local result=$?
    trap - EXIT HUP INT TERM
    if (( ! committed )) && [[ $(stat -c '%d:%i' -- "$live" 2>/dev/null || true) == "$stage_inode" ]]; then
        echo 'Theme verification failed. Restoring previous files.' >&2
        if (( had_theme )); then
            rename_theme "$stage" "$live" exchange || { echo "Rollback failed. Backup: $backup. Staging: $stage" >&2; exit 1; }
        else
            rename_theme "$live" "$stage" no-replace || { echo "Rollback failed. Backup: $backup" >&2; exit 1; }
        fi
        wp_state refresh > "$backup/rollback.json" || echo "Previous files restored. Cache refresh needs attention." >&2
    fi
    if [[ -d "$stage" ]]; then rm -rf -- "$stage"; fi
    if (( result != 0 )); then printf 'Release record: %s\n' "$backup" >&2; fi
    exit "$result"
}
trap cleanup EXIT
trap 'exit 129' HUP
trap 'exit 130' INT
trap 'exit 143' TERM

tar --no-same-owner -xzf - -C "$stage"
test -s "$stage/style.css"
reference="$themes"
if (( had_theme )); then reference="$live"; fi
chown -R --reference="$reference" "$stage"
chmod -R u=rwX,go=rX "$stage"
find "$stage" -type f -name '*.php' -exec touch {} +
docker compose exec -T --user www-data wordpress bash -e -o pipefail -c '
    test -r "$1/style.css"
    find "$1" -type f -name "*.php" -print0 | xargs -0 -r -n 1 php -l
' _ "/var/www/html/wp-content/themes/${stage##*/}" </dev/null > "$backup/php-lint.log" 2>&1 || {
    cat "$backup/php-lint.log" >&2
    exit 1
}

if (( had_theme )); then
    rename_theme "$stage" "$live" exchange
else
    rename_theme "$stage" "$live" no-replace
fi
wp_state verify > "$backup/after.json"
python3 - "$backup" <<'PY'
import json
from pathlib import Path
import subprocess
import sys
from urllib.parse import urlsplit

backup = Path(sys.argv[1])
before = json.loads((backup / "before.json").read_text())
after = json.loads((backup / "after.json").read_text())
if before["affected_sites"] != after["affected_sites"]:
    raise RuntimeError("Theme assignments or WooCommerce page assignments changed during the release.")
sites = after["affected_sites"]
if sites:
    address = subprocess.check_output(["docker", "compose", "port", "nginx", "80"],
                                      stdin=subprocess.DEVNULL, text=True)
    port = int(address.splitlines()[0].rsplit(":", 1)[1])
    for site in sites.values():
        url = urlsplit(site["url"])
        subprocess.run([
            "curl", "--fail", "--silent", "--show-error", "--max-time", "12", "--retry", "1",
            "--output", "/dev/null", "--header", f"Host: {url.netloc}",
            "--header", f"X-Forwarded-Proto: {url.scheme}", "--header", "Cache-Control: no-cache",
            f"http://127.0.0.1:{port}{url.path or '/'}",
        ], check=True)
print(f"Published {after['slug']} {after['installed_version'] or ''}".rstrip())
PY
committed=1
printf 'Backup and release record: %s\n' "$backup"
BASH
)

# SSH invokes the remote login shell with one command string, so quote every argument.
printf -v remote_command 'bash -c %q -- %q %q %q %q' "$worker" "$project" "$network" "$theme" "$mode"
ssh_command=(ssh -o BatchMode=yes -o ConnectTimeout=10 -o ServerAliveInterval=10 -- "$host" "$remote_command")
if [[ $mode == preview ]]; then
    "${ssh_command[@]}" </dev/null
else
    COPYFILE_DISABLE=1 tar --exclude='.DS_Store' --exclude='._*' --exclude='.git' -czf - -C "$source_dir" . |
        "${ssh_command[@]}"
fi
