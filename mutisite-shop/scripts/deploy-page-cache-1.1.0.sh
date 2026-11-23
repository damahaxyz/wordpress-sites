#!/usr/bin/env bash
# Run from the extracted, reviewed release directory on contabo2.
set -Eeuo pipefail
release_root=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)
project=/root/wordpress-sites/mutisite-shop
cd "$project"
python3 - "$release_root" <<'PY'
import hashlib,json,sys
from pathlib import Path
r=Path(sys.argv[1]);m=json.loads((r/'manifest.json').read_text())
for name,digest in m['files'].items():
 assert hashlib.sha256((r/name).read_bytes()).hexdigest()==digest,name
for name,digest in m['previous_host_files'].items():
 if digest is None:assert not Path(name).exists(),'Unexpected host file: '+name
 else:assert hashlib.sha256(Path(name).read_bytes()).hexdigest()==digest,'Previous host source changed: '+name
PY
docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php";require_once ABSPATH."wp-admin/includes/plugin.php";$p=WP_PLUGIN_DIR."/page-cache-plugin/";if(home_url()!=="https://www.courtvoro.com"||!is_plugin_active_for_network("page-cache-plugin/page-cache-plugin.php")||getenv("PAGE_CACHE_ENABLED")!=="1"||hash_file("sha256",$p."page-cache-plugin.php")!=="b23eb7efa22d84329b7ce07609891fb32d1da6c5641438bac4438f24e6389e4e"||hash_file("sha256",$p."includes/class-page-cache.php")!=="89bc6ab8c4d8a8556ff5115366d42c6144f194c6838636752f1cd7fac607181b"){throw new RuntimeException("Previous runtime or target changed");}'
# Validate new Nginx/njs in an isolated container before touching the running files.
docker compose run --rm --no-deps -T -v "$release_root/nginx/conf.d/page-cache.conf:/etc/nginx/conf.d/page-cache.conf:ro" -v "$release_root/plugin/page-cache-plugin/nginx/page-cache.mjs:/etc/nginx/page-cache.mjs:ro" nginx nginx -t
backup_dir=$(mktemp -d "$project/backups/page-cache-1.1.0.XXXXXX")
chmod 700 "$backup_dir"
for path in nginx/conf.d/page-cache.conf plugin/page-cache-plugin/page-cache-plugin.php plugin/page-cache-plugin/includes/class-page-cache.php plugin/page-cache-plugin/nginx/page-cache.mjs plugin/page-cache-plugin/README.md plugin/page-cache-plugin/includes/class-cookie-policy.php plugin/page-cache-plugin/includes/class-cookie-admin.php plugin/page-cache-plugin/docs/COOKIE-REFERENCE.md;do
 mkdir -p "$backup_dir/host/$(dirname -- "$path")"
 if [[ -f "$path" ]];then cp -p "$path" "$backup_dir/host/$path";fi
done
docker compose exec -T wordpress tar -czf - -C /var/www/html/wp-content/plugins page-cache-plugin > "$backup_dir/runtime-plugin.tar.gz"
docker compose cp "$release_root/scripts/container/page-cache-1.1.0-release.php" wordpress:/tmp/pcp-cookie-release.php
docker compose exec -T wordpress php /tmp/pcp-cookie-release.php state > "$backup_dir/before.json"
docker compose cp "$release_root/runtime/packages/page-cache-plugin-1.1.0.zip" wordpress:/tmp/pcp-cookie-release.zip
docker compose exec -T wordpress php -r '$z=new ZipArchive();if($z->open("/tmp/pcp-cookie-release.zip")!==true)throw new RuntimeException("ZIP failed");for($i=0;$i<$z->numFiles;$i++){$n=$z->getNameIndex($i);if(!str_starts_with($n,"page-cache-plugin/")||str_contains($n,".."))throw new RuntimeException("Unsafe path");}if(!$z->extractTo("/tmp/pcp-cookie-staging"))throw new RuntimeException("Extract failed");'
docker compose exec -T wordpress sh -ec 'find /tmp/pcp-cookie-staging -name "*.php" -exec php -l {} \;'
changed=0
finish(){
 code=$?
 if [[ "$code" != 0 && "$changed" == 1 ]];then
  echo 'Release failed; restoring Page Cache files and Nginx.' >&2
  for path in nginx/conf.d/page-cache.conf plugin/page-cache-plugin/page-cache-plugin.php plugin/page-cache-plugin/includes/class-page-cache.php plugin/page-cache-plugin/nginx/page-cache.mjs plugin/page-cache-plugin/README.md plugin/page-cache-plugin/includes/class-cookie-policy.php plugin/page-cache-plugin/includes/class-cookie-admin.php plugin/page-cache-plugin/docs/COOKIE-REFERENCE.md;do if [[ -f "$backup_dir/host/$path" ]];then cat "$backup_dir/host/$path" > "$project/$path";else rm -f "$project/$path";fi;done
  docker compose cp "$backup_dir/runtime-plugin.tar.gz" wordpress:/tmp/pcp-cookie-rollback.tar.gz
  docker compose exec -T wordpress rm -rf /var/www/html/wp-content/plugins/page-cache-plugin
  docker compose exec -T wordpress tar -xzf /tmp/pcp-cookie-rollback.tar.gz -C /var/www/html/wp-content/plugins
  docker compose exec -T nginx nginx -t && docker compose exec -T nginx nginx -s reload
  docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php";require_once ABSPATH."wp-admin/includes/plugin.php";wp_clean_plugins_cache(false);\MutisiteShop\PageCache\Page_Cache::instance()->purge(true,"Cookie policy release rollback");'
 fi
 docker compose exec -T wordpress rm -rf /tmp/pcp-cookie-staging || true
 docker compose exec -T wordpress rm -f /tmp/pcp-cookie-release.php /tmp/pcp-cookie-release.zip /tmp/pcp-cookie-rollback.tar.gz || true
 exit "$code"
}
trap finish EXIT
changed=1
docker compose exec -T wordpress sh -ec 'cp -a /tmp/pcp-cookie-staging/page-cache-plugin/. /var/www/html/wp-content/plugins/page-cache-plugin/; chown -R www-data:www-data /var/www/html/wp-content/plugins/page-cache-plugin'
# Preserve host-file inodes: these exact files are bind-mounted into running Nginx.
for path in nginx/conf.d/page-cache.conf plugin/page-cache-plugin/page-cache-plugin.php plugin/page-cache-plugin/includes/class-page-cache.php plugin/page-cache-plugin/nginx/page-cache.mjs plugin/page-cache-plugin/README.md plugin/page-cache-plugin/includes/class-cookie-policy.php plugin/page-cache-plugin/includes/class-cookie-admin.php plugin/page-cache-plugin/docs/COOKIE-REFERENCE.md;do mkdir -p "$project/$(dirname -- "$path")";cat "$release_root/$path" > "$project/$path";done
docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php";require_once ABSPATH."wp-admin/includes/plugin.php";wp_clean_plugins_cache(false);$r=\MutisiteShop\PageCache\Page_Cache::instance()->purge(true,"Private-state cookie bypass strategy");if(is_wp_error($r))throw new RuntimeException($r->get_error_message());'
docker compose exec -T wordpress php /tmp/pcp-cookie-release.php check
docker compose exec -T nginx nginx -t
docker compose exec -T nginx nginx -s reload
docker compose exec -T wordpress php /tmp/pcp-cookie-release.php state > "$backup_dir/after.json"
python3 - "$backup_dir" <<'PY'
import json,sys
from pathlib import Path
p=Path(sys.argv[1]);a=json.loads((p/'before.json').read_text());b=json.loads((p/'after.json').read_text());assert a==b,'Unexpected business setting, visibility, theme or activation change'
print('Site options, visibility, themes and plugin activation unchanged.')
PY
python3 "$release_root/scripts/verify-page-cache-1.1.0.py" "$backup_dir"
changed=0
printf 'DEPLOYED Page Cache 1.1.0 cookie policy.\nBACKUP=%s\n' "$backup_dir"
