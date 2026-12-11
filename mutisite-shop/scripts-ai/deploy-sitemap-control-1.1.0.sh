#!/usr/bin/env bash
set -Eeuo pipefail
cd /root/wordpress-sites/mutisite-shop
printf '%s  %s\n' '9e1c59b7432f8ae9ad9f9f992bd5324803cd909352d4a7fe9953d8974c8e1793' 'runtime/packages/sitemap-control-1.1.0.zip' | sha256sum -c -
backup_dir=$(mktemp -d /root/wordpress-sites/mutisite-shop/backups/sitemap-control-1.1.0.XXXXXX)
chmod 700 "$backup_dir"
docker compose exec -T wordpress php -r '$p="/var/www/html/wp-content/plugins/";if(hash_file("sha256",$p."sitemap-control/sitemap-control.php")!=="4f49ab76e09c12e0cf3a0f12df7f2473880856084131f4918601c28691ebcb09"){throw new RuntimeException("Expected 1.0.0 source changed");}if(file_exists($p.".sitemap-control-staging")){throw new RuntimeException("Unexpected staging directory");}'
docker compose exec -T wordpress tar -czf - -C /var/www/html/wp-content/plugins sitemap-control > "$backup_dir/sitemap-control-1.0.0.tar.gz"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/sitemap-control-release.php state > "$backup_dir/before.json"
chmod 600 "$backup_dir"/*
docker compose cp runtime/packages/sitemap-control-1.1.0.zip wordpress:/tmp/sitemap-control-1.1.0-release.zip
docker compose cp runtime/packages/sitemap-control-1.1.0-footer-links.json wordpress:/tmp/sitemap-control-1.1.0-footer-links.json
changed=0
finish(){
 code=$?
 if [[ "$code" != 0 && "$changed" == 1 ]];then
  echo 'Release failed; restoring 1.0.0 plugin files and settings.' >&2
  docker compose cp "$backup_dir/before.json" wordpress:/tmp/sc-featured-rollback-state.json
  docker compose cp "$backup_dir/sitemap-control-1.0.0.tar.gz" wordpress:/tmp/sc-featured-rollback.tar.gz
  docker compose exec -T wordpress rm -rf /var/www/html/wp-content/plugins/sitemap-control
  docker compose exec -T wordpress tar -xzf /tmp/sc-featured-rollback.tar.gz -C /var/www/html/wp-content/plugins
  docker compose exec -T wordpress php /opt/mutisite/scripts-ai/sitemap-control-release.php rollback /tmp/sc-featured-rollback-state.json
 fi
 docker compose exec -T wordpress rm -rf /var/www/html/wp-content/plugins/.sitemap-control-staging || true
 docker compose exec -T wordpress rm -f /tmp/sitemap-control-1.1.0-release.zip /tmp/sitemap-control-1.1.0-footer-links.json /tmp/sc-featured-rollback-state.json /tmp/sc-featured-rollback.tar.gz || true
 exit "$code"
}
trap finish EXIT
docker compose exec -T wordpress php -r '$target="/var/www/html/wp-content/plugins/.sitemap-control-staging";mkdir($target,0755);$zip=new ZipArchive();if($zip->open("/tmp/sitemap-control-1.1.0-release.zip")!==true){throw new RuntimeException("Cannot open ZIP");}for($i=0;$i<$zip->numFiles;$i++){$n=$zip->getNameIndex($i);if(!str_starts_with($n,"sitemap-control/")||str_contains($n,"..")){throw new RuntimeException("Unexpected ZIP path");}}if(!$zip->extractTo($target)){throw new RuntimeException("Extract failed");}$zip->close();'
docker compose exec -T wordpress sh -ec 'find /var/www/html/wp-content/plugins/.sitemap-control-staging -name "*.php" -exec php -l {} \;'
changed=1
# Keep the running tree until the validated replacement is ready; rename within the same volume.
docker compose exec -T wordpress sh -ec 'mv /var/www/html/wp-content/plugins/sitemap-control /var/www/html/wp-content/plugins/.sitemap-control-staging/previous; mv /var/www/html/wp-content/plugins/.sitemap-control-staging/sitemap-control /var/www/html/wp-content/plugins/sitemap-control; chown -R www-data:www-data /var/www/html/wp-content/plugins/sitemap-control'
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/sitemap-control-featured-release.php apply /tmp/sitemap-control-1.1.0-footer-links.json > "$backup_dir/applied.json"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/sitemap-control-featured-release.php verify /tmp/sitemap-control-1.1.0-footer-links.json > "$backup_dir/verification.json"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/sitemap-control-release.php state > "$backup_dir/after.json"
python3 - "$backup_dir" <<'PY'
import json,sys
from pathlib import Path
p=Path(sys.argv[1]);a=json.loads((p/'before.json').read_text());b=json.loads((p/'after.json').read_text())
assert a['network_plugins']==b['network_plugins']
for x,y in zip(a['sites'],b['sites']):
 assert x['id']==y['id']
 if x['id']==1:
  old=x['options']['sitemap_control_settings'];new=y['options']['sitemap_control_settings']
  assert len(new.pop('featured_urls'))==16
  old.pop('featured_urls',None)
 assert x==y, 'Unexpected setting, theme, policy, activation or other-site change'
print('Only A featured_urls changed. Other settings and B/C unchanged.')
PY
docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php";$r=\MutisiteShop\PageCache\Page_Cache::instance()->purge(false,"Sitemap Control 1.1.0 and featured footer URLs released");if(is_wp_error($r)){throw new RuntimeException($r->get_error_message());}'
python3 scripts-ai/verify-sitemap-control-1.1.0.py "$backup_dir"
changed=0
printf 'DEPLOYED Sitemap Control 1.1.0 on A; 16 footer filter URLs included.\nBACKUP=%s\n' "$backup_dir"
