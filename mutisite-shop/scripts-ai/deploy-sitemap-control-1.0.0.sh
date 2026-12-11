#!/usr/bin/env bash
set -Eeuo pipefail
cd /root/wordpress-sites/mutisite-shop
printf '%s  %s\n' '24d3e771b60a6b76f96657665c0e4bf918743ced29ef208a0eaf24c16820267b' 'runtime/packages/sitemap-control-1.0.0.zip' | sha256sum -c -
backup_dir=$(mktemp -d /root/wordpress-sites/mutisite-shop/backups/sitemap-control-1.0.0.XXXXXX)
chmod 700 "$backup_dir"
docker compose exec -T wordpress php -r '$p="/var/www/html/wp-content/plugins/";if(hash_file("sha256",$p."store-policy-visibility/store-policy-visibility.php")!=="853a94d835a39a7900480a2dd56ae724fd13cfe0786c133ca6a7abf36b234902"){throw new RuntimeException("Old plugin source changed");}if(file_exists($p."sitemap-control")||file_exists($p.".sitemap-control-staging")){throw new RuntimeException("Unexpected release directory");}'
docker compose exec -T wordpress tar -czf - -C /var/www/html/wp-content/plugins store-policy-visibility > "$backup_dir/store-policy-visibility-1.0.0.tar.gz"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/sitemap-control-release.php state > "$backup_dir/before.json"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/auto-apply-release-state.php > "$backup_dir/business-before.json"
chmod 600 "$backup_dir"/*
docker compose cp runtime/packages/sitemap-control-1.0.0.zip wordpress:/tmp/sitemap-control-release.zip
docker compose exec -T wordpress php -r '$target="/var/www/html/wp-content/plugins/.sitemap-control-staging";mkdir($target,0755);$zip=new ZipArchive();if($zip->open("/tmp/sitemap-control-release.zip")!==true){throw new RuntimeException("Cannot open ZIP");}for($i=0;$i<$zip->numFiles;$i++){$n=$zip->getNameIndex($i);if(!str_starts_with($n,"sitemap-control/")||str_contains($n,"..")){throw new RuntimeException("Unexpected ZIP path");}}if(!$zip->extractTo($target)){throw new RuntimeException("Extract failed");}$zip->close();'
docker compose exec -T wordpress sh -ec 'find /var/www/html/wp-content/plugins/.sitemap-control-staging -name "*.php" -exec php -l {} \;'
changed=0
finish(){
 code=$?
 if [[ "$code" != 0 && "$changed" == 1 ]];then
  echo 'Release failed; restoring previous plugin state.' >&2
  docker compose cp "$backup_dir/before.json" wordpress:/tmp/sc-rollback-state.json
  docker compose cp "$backup_dir/store-policy-visibility-1.0.0.tar.gz" wordpress:/tmp/sc-policy-rollback.tar.gz
  docker compose exec -T wordpress tar -xzf /tmp/sc-policy-rollback.tar.gz -C /var/www/html/wp-content/plugins
  docker compose exec -T wordpress php /opt/mutisite/scripts-ai/sitemap-control-release.php rollback /tmp/sc-rollback-state.json
  docker compose exec -T wordpress rm -rf /var/www/html/wp-content/plugins/sitemap-control /var/www/html/wp-content/plugins/.sitemap-control-staging
 fi
 exit "$code"
}
trap finish EXIT
changed=1
docker compose exec -T wordpress sh -ec 'mv /var/www/html/wp-content/plugins/.sitemap-control-staging/sitemap-control /var/www/html/wp-content/plugins/sitemap-control; chown -R www-data:www-data /var/www/html/wp-content/plugins/sitemap-control'
docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php";wp_clean_plugins_cache(false);'
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/sitemap-control-release.php apply
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/sitemap-control-release.php verify > "$backup_dir/verification.json"
docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php";$r=\MutisiteShop\PageCache\Page_Cache::instance()->purge(false,"Sitemap Control published; policy plugin retired");if(is_wp_error($r)){throw new RuntimeException($r->get_error_message());}'
# Check live policy pages after deactivation, before deleting the old plugin files.
for page in privacy-policy terms-of-service; do
 curl -fsS --retry 1 --max-time 30 "https://www.courtvoro.com/$page/" -o "$backup_dir/$page.html"
 python3 - "$backup_dir/$page.html" <<'PY'
from pathlib import Path
import sys
body=Path(sys.argv[1]).read_text()
assert "name='woo-coming-soon-page'" not in body and 'name="woo-coming-soon-page"' not in body
PY
done
docker compose exec -T wordpress rm -rf /var/www/html/wp-content/plugins/store-policy-visibility
docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php";wp_clean_plugins_cache(false);'
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/sitemap-control-release.php state > "$backup_dir/after.json"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/auto-apply-release-state.php > "$backup_dir/business-after.json"
python3 - "$backup_dir" <<'PY'
from pathlib import Path
import json,sys
p=Path(sys.argv[1]);before=json.loads((p/'before.json').read_text());after=json.loads((p/'after.json').read_text())
assert before['network_plugins']==after['network_plugins']
for a,b in zip(before['sites'],after['sites']):
 assert a['id']==b['id']
 if a['id']==1:
  old=a['options'].pop('active_plugins');new=b['options'].pop('active_plugins')
  old=list(old.values()) if isinstance(old,dict) else old
  new=list(new.values()) if isinstance(new,dict) else new
  assert set(new)==(set(old)-{'store-policy-visibility/store-policy-visibility.php'})|{'sitemap-control/sitemap-control.php'}
 assert a==b, 'Unexpected site setting or policy change'
a=json.loads((p/'business-before.json').read_text());b=json.loads((p/'business-after.json').read_text())
assert a['network_plugins']==b['network_plugins']
for x,y in zip(a['sites'],b['sites']):
 assert x['id']==y['id']
 if x['id']==1:
  old=x['options'].pop('active_plugins');new=y['options'].pop('active_plugins')
  old=list(old.values()) if isinstance(old,dict) else old
  new=list(new.values()) if isinstance(new,dict) else new
  assert set(new)==(set(old)-{'store-policy-visibility/store-policy-visibility.php'})|{'sitemap-control/sitemap-control.php'}
 assert x['options']==y['options']
 assert x['cart_page']==y['cart_page'] and x['checkout_page']==y['checkout_page']
 assert x['marked_coupons']==y['marked_coupons'] and x['cards']==y['cards']
print('Site settings, policies, themes, coupons and B/C activation unchanged.')
PY
docker compose exec -T wordpress sh -ec 'test ! -e /var/www/html/wp-content/plugins/store-policy-visibility; rm -rf /var/www/html/wp-content/plugins/.sitemap-control-staging; rm -f /tmp/sitemap-control-release.zip'
changed=0
printf 'DEPLOYED Sitemap Control 1.0.0 on A; Store Policy Visibility removed.\nBACKUP=%s\n' "$backup_dir"
