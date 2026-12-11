#!/usr/bin/env bash
set -Eeuo pipefail

usage() {
    cat <<'USAGE'
Usage: scripts/deploy-plugin.sh [--dry-run] PLUGIN_SLUG

Publish plugin/PLUGIN_SLUG to the production WordPress plugins directory.
--dry-run reports the installed version and activation scope without uploading files.
Publishing preserves the network and per-site activation settings.

Overrides:
  MUTISITE_DEPLOY_HOST         root@mutisite-shop
  MUTISITE_DEPLOY_PROJECT_DIR  /root/wordpress-sites/mutisite-shop
  MUTISITE_DEPLOY_NETWORK_URL  https://www.courtvoro.com
USAGE
}

mode=publish
case "${1:-}" in
    --help|-h) usage; exit 0 ;;
    --dry-run) mode=inspect; shift ;;
esac
if [[ $# != 1 || ! $1 =~ ^[a-z0-9][a-z0-9_-]*$ ]]; then
    usage >&2
    exit 2
fi
slug=$1
case "$slug" in
    admin-ip-allowlist|page-cache-plugin)
        printf 'See plugin/%s/README.md for the Compose deployment steps.\n' "$slug" >&2
        exit 2
        ;;
esac

repo=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd -P)
source_dir="$repo/plugin/$slug"
host=${MUTISITE_DEPLOY_HOST:-root@mutisite-shop}
project=${MUTISITE_DEPLOY_PROJECT_DIR:-/root/wordpress-sites/mutisite-shop}
network=${MUTISITE_DEPLOY_NETWORK_URL:-https://www.courtvoro.com}
[[ -d "$source_dir" && ! -L "$source_dir" && -f "$source_dir/$slug.php" ]] || {
    printf 'Plugin entry required: %s/%s.php\n' "$source_dir" "$slug" >&2
    exit 1
}
special=$(find "$source_dir" ! -type f ! -type d -print)
if [[ -n $special ]]; then
    printf 'Plugin contains links or special files:\n%s\n' "$special" >&2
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
volume=$(docker inspect --format '{{range .Mounts}}{{if and (eq .Destination "/var/www/html") .RW}}{{.Source}}{{end}}{{end}}' "$container" </dev/null)
test -n "$volume"
container_plugins=/var/www/html/wp-content/plugins
mounts=$(docker inspect --format '{{range .Mounts}}{{println .Destination}}{{end}}' "$container" </dev/null)
while IFS= read -r mount; do
    if [[ "$mount" == /var/www/html/wp-content || "$mount" == "$container_plugins" ||
        "$mount" == "$container_plugins/$slug" || "$mount" == "$container_plugins/$slug/"* ]]; then
        printf 'Plugin path is managed by a Docker mount: %s\n' "$mount" >&2
        exit 1
    fi
done <<< "$mounts"
plugins="$volume/wp-content/plugins"
live="$plugins/$slug"
[[ -d "$plugins" && ! -L "$volume/wp-content" && ! -L "$plugins" ]]
if [[ -L "$live" || ( -e "$live" && ! -d "$live" ) ]]; then
    printf 'Unexpected plugin path: %s\n' "$live" >&2
    exit 1
fi
if [[ -d "$live" && ! -f "$live/$slug.php" ]]; then
    printf 'Installed plugin has a different entry point: %s\n' "$live" >&2
    exit 1
fi

wp_state() {
    local inspector
    inspector=$(cat <<'PHP'
[$release_network, $release_slug, $release_action, $release_detail, $release_site_id] = array_pad(array_slice($argv, 1), 5, '');
if ($release_action === 'site') {
    $release_url = parse_url($release_detail);
    $_SERVER['HTTP_HOST'] = $release_url['host'] . (isset($release_url['port']) ? ':' . $release_url['port'] : '');
    $_SERVER['REQUEST_URI'] = $release_url['path'] ?? '/';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    if (($release_url['scheme'] ?? '') === 'https') {
        $_SERVER['HTTPS'] = 'on';
    }
}
require '/var/www/html/wp-load.php';
if (!is_multisite() || wp_get_environment_type() !== 'production'
    || untrailingslashit(get_home_url(get_main_site_id())) !== untrailingslashit($release_network)
    || WP_PLUGIN_DIR !== '/var/www/html/wp-content/plugins') {
    throw new RuntimeException('Unexpected production network or plugins directory.');
}
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$entry = "$release_slug/$release_slug.php";
$file = WP_PLUGIN_DIR . "/$entry";
if ($release_action === 'site') {
    if (get_current_blog_id() !== (int) $release_site_id || !in_array(realpath($file), get_included_files(), true)) {
        throw new RuntimeException("Plugin did not load on site $release_site_id.");
    }
    echo "Verified site $release_site_id" . PHP_EOL;
    return;
}
if ($release_action === 'candidate') {
    $data = get_plugin_data("$release_detail/$release_slug.php", false, false);
    if ($data['Name'] === '' || !is_php_version_compatible($data['RequiresPHP'])
        || !is_wp_version_compatible($data['RequiresWP'])) {
        throw new RuntimeException('Invalid plugin header or incompatible WordPress/PHP version.');
    }
    echo wp_json_encode($data['Version'], JSON_THROW_ON_ERROR) . PHP_EOL;
    return;
}
if ($release_action === 'verify') {
    wp_clean_plugins_cache(false);
}
$is_active = static function (array $entries) use ($release_slug, $entry): bool {
    foreach ($entries as $active) {
        if (str_starts_with($active, "$release_slug/") && $active !== $entry) {
            throw new RuntimeException("Found active plugin under a different entry point: $active");
        }
    }
    return in_array($entry, $entries, true);
};
$network_active = $is_active(array_keys((array) get_site_option('active_sitewide_plugins', [])));
$sites = [];
foreach (get_sites(['number' => 0, 'network_id' => get_current_network_id()]) as $site) {
    $id = (int) $site->blog_id;
    $site_active = $is_active((array) get_blog_option($id, 'active_plugins', []));
    if ($network_active || $site_active) {
        $sites[$id] = [
            'url' => get_home_url($id, '/'),
            'site_active' => $site_active,
            'available' => !$site->archived && !$site->spam && !$site->deleted,
        ];
    }
}
ksort($sites);
$data = is_file($file) ? get_plugin_data($file, false, false) : null;
echo wp_json_encode([
    'plugin' => $entry,
    'installed_version' => $data['Version'] ?? null,
    'network_active' => $network_active,
    'affected_sites' => (object) $sites,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
PHP
    )
    docker exec --user www-data "$container" php -r "$inspector" -- "$network" "$slug" "$@" </dev/null
}

if [[ $mode == inspect ]]; then
    wp_state inspect
    exit
fi

mkdir -p -- backups
exec 9>backups/.plugin-release.lock
flock -n 9 || { echo 'Another plugin release is running.' >&2; exit 1; }
backup=$(mktemp -d "$PWD/backups/plugin-$slug.XXXXXXXX")
wp_state inspect > "$backup/before.json"
had_plugin=0
if [[ -d "$live" ]]; then
    had_plugin=1
    tar -czf "$backup/previous-plugin.tar.gz" -C "$plugins" -- "$slug"
    tar -tzf "$backup/previous-plugin.tar.gz" >/dev/null
fi
stage=$(mktemp -d "$plugins/.$slug-release.XXXXXXXX")
stage_inode=$(stat -c '%d:%i' -- "$stage")
committed=0

rename_plugin() {
    python3 - "$@" <<'PY'
import ctypes
import os
import sys

source, dest, operation = sys.argv[1:]
rename = ctypes.CDLL(None, use_errno=True).renameat2
rename.argtypes = (ctypes.c_int, ctypes.c_char_p, ctypes.c_int, ctypes.c_char_p, ctypes.c_uint)
rename.restype = ctypes.c_int
flags = {"no-replace": 1, "exchange": 2}[operation]
if rename(-100, os.fsencode(source), -100, os.fsencode(dest), flags):
    error = ctypes.get_errno()
    raise OSError(error, os.strerror(error), dest)
PY
}

cleanup() {
    local result=$?
    trap - EXIT HUP INT TERM
    if (( ! committed )) && [[ $(stat -c '%d:%i' -- "$live" 2>/dev/null || true) == "$stage_inode" ]]; then
        echo 'Plugin verification failed. Restoring previous files.' >&2
        if (( had_plugin )); then
            rename_plugin "$stage" "$live" exchange || { echo "Rollback failed. Backup: $backup. Staging: $stage" >&2; exit 1; }
        else
            rename_plugin "$live" "$stage" no-replace || { echo "Rollback failed. Backup: $backup" >&2; exit 1; }
        fi
        wp_state verify > "$backup/rollback.json" || echo "Previous files restored. WordPress verification needs attention." >&2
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
test -s "$stage/$slug.php"
reference="$plugins"
if (( had_plugin )); then reference="$live"; fi
chown -R --reference="$reference" "$stage"
chmod -R u=rwX,go=rX "$stage"
find "$stage" -type f -name '*.php' -exec touch {} +
stage_path="$container_plugins/${stage##*/}"
docker exec --user www-data "$container" bash -e -o pipefail -c '
    test -r "$1/$2.php"
    find "$1" -type f -name "*.php" -print0 | xargs -0 -r -n 1 php -l
' _ "$stage_path" "$slug" </dev/null > "$backup/php-lint.log" 2>&1 || {
    cat "$backup/php-lint.log" >&2
    exit 1
}
wp_state candidate "$stage_path" > "$backup/candidate.json"

if (( had_plugin )); then
    rename_plugin "$stage" "$live" exchange
else
    rename_plugin "$stage" "$live" no-replace
fi
wp_state verify > "$backup/after.json"
python3 - "$backup" <<'PY'
import json
from pathlib import Path
import sys

backup = Path(sys.argv[1])
before = json.loads((backup / "before.json").read_text())
after = json.loads((backup / "after.json").read_text())
candidate = json.loads((backup / "candidate.json").read_text())
if after["installed_version"] != candidate:
    raise RuntimeError("The installed plugin version does not match the release.")
for key in ("network_active", "affected_sites"):
    if before[key] != after[key]:
        raise RuntimeError("Plugin activation scope changed during the release.")
with (backup / "sites-to-check.tsv").open("w") as target:
    for site_id, site in after["affected_sites"].items():
        if site["available"]:
            print(site_id, site["url"], sep="\t", file=target)
PY
while IFS=$'\t' read -r site_id site_url; do
    result=$(wp_state site "$site_url" "$site_id")
    if [[ $result != "Verified site $site_id" ]]; then
        printf 'WordPress verification did not complete on site %s.\n' "$site_id" >&2
        exit 1
    fi
    printf '%s\n' "$result" >> "$backup/site-checks.log"
done < "$backup/sites-to-check.tsv"
committed=1
cat -- "$backup/after.json"
printf 'Backup and release record: %s\n' "$backup"
BASH
)

printf -v remote_command 'bash -c %q -- %q %q %q %q' "$worker" "$project" "$network" "$slug" "$mode"
ssh_command=(ssh -o BatchMode=yes -o StrictHostKeyChecking=yes -o ConnectTimeout=10 -o ServerAliveInterval=10 -- "$host" "$remote_command")
if [[ $mode == inspect ]]; then
    "${ssh_command[@]}" </dev/null
else
    COPYFILE_DISABLE=1 tar --exclude='.DS_Store' --exclude='._*' --exclude='.git' -czf - -C "$source_dir" . |
        "${ssh_command[@]}"
fi
