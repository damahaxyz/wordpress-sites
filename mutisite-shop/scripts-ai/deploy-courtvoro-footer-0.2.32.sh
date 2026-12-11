#!/usr/bin/env bash
# Release only CourtVoro presentation files, with source guards and automatic rollback.
set -Eeuo pipefail
cd /root/wordpress-sites/mutisite-shop
backup_dir=$(mktemp -d /root/wordpress-sites/mutisite-shop/backups/courtvoro-footer-0.2.32.XXXXXX)
chmod 700 "$backup_dir"
docker compose cp runtime/packages/courtvoro-footer-before-hashes.json wordpress:/tmp/cv-footer-before-hashes.json
docker compose exec -T wordpress php -r '$m=json_decode(file_get_contents("/tmp/cv-footer-before-hashes.json"),true,512,JSON_THROW_ON_ERROR);foreach($m as$p=>$h){if(hash_file("sha256","/var/www/html/wp-content/themes/".$p)!==$h){throw new RuntimeException("Concurrent theme change: ".$p);}}foreach(["inc/footer.php","assets/footer.css"]as$p){if(file_exists("/var/www/html/wp-content/themes/courtvoro/".$p)){throw new RuntimeException("Unexpected footer file: ".$p);}}echo "Previous source verified.\n";'
docker compose exec -T wordpress tar -czf - -C /var/www/html/wp-content/themes courtvoro > "$backup_dir/courtvoro-0.2.31.tar.gz"
state(){
 docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php";$sites=[];foreach(get_sites(["number"=>0])as$s){switch_to_blog($s->blog_id);$options=[];foreach(["stylesheet","template","theme_mods_courtvoro","woocommerce_shop_page_id","woocommerce_cart_page_id","woocommerce_checkout_page_id","woocommerce_myaccount_page_id","wp_page_for_privacy_policy","woocommerce_coming_soon","woocommerce_enable_myaccount_registration","woocommerce_currency","sa_aacscwc_auto_apply_coupons"]as$k){$options[$k]=get_option($k);} $menus=[];foreach(get_nav_menu_locations()as$loc=>$id){$menus[$loc]=wp_get_nav_menu_items($id);} $sites[]=["id"=>(int)$s->blog_id,"options"=>$options,"menus"=>$menus];restore_current_blog();}echo json_encode(["network_plugins"=>get_site_option("active_sitewide_plugins"),"sites"=>$sites]);'
}
state > "$backup_dir/state.json"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/auto-apply-release-state.php > "$backup_dir/business-before.json"
chmod 600 "$backup_dir"/*
docker compose cp runtime/packages/courtvoro-0.2.32.tar.gz wordpress:/tmp/cv-footer-release.tar.gz
docker compose exec -T wordpress sh -ec 'test ! -e /var/www/html/wp-content/themes/.cv-footer-staging; test ! -e /var/www/html/wp-content/themes/.cv-footer-previous; mkdir -p /var/www/html/wp-content/themes/.cv-footer-staging/courtvoro; cp -a /var/www/html/wp-content/themes/courtvoro/. /var/www/html/wp-content/themes/.cv-footer-staging/courtvoro/; tar -xzf /tmp/cv-footer-release.tar.gz -C /var/www/html/wp-content/themes/.cv-footer-staging; chown -R www-data:www-data /var/www/html/wp-content/themes/.cv-footer-staging/courtvoro; php -l /var/www/html/wp-content/themes/.cv-footer-staging/courtvoro/footer.php; php -l /var/www/html/wp-content/themes/.cv-footer-staging/courtvoro/inc/footer.php; php -l /var/www/html/wp-content/themes/.cv-footer-staging/courtvoro/functions.php'
changed=0
finish(){
 code=$?
 if [[ "$code" != 0 && "$changed" == 1 ]];then
  echo 'Verification failed; restoring previous theme.' >&2
  docker compose exec -T wordpress sh -ec 'test -d /var/www/html/wp-content/themes/.cv-footer-previous; rm -rf /var/www/html/wp-content/themes/courtvoro; mv /var/www/html/wp-content/themes/.cv-footer-previous /var/www/html/wp-content/themes/courtvoro'
  docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php";wp_clean_themes_cache(true);\MutisiteShop\PageCache\Page_Cache::instance()->purge(false,"Footer release rolled back");'
 fi
 exit "$code"
}
trap finish EXIT
docker compose exec -T wordpress mv /var/www/html/wp-content/themes/courtvoro /var/www/html/wp-content/themes/.cv-footer-previous
changed=1
docker compose exec -T wordpress mv /var/www/html/wp-content/themes/.cv-footer-staging/courtvoro /var/www/html/wp-content/themes/courtvoro
docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php";wp_clean_themes_cache(true);if(get_stylesheet()!=="courtvoro"||wp_get_theme()->get("Version")!=="0.2.32"||!function_exists("courtvoro_footer_links")){throw new RuntimeException("Theme mismatch");}$groups=[];foreach(["teams","audience","edition","help","explore"]as$g){$groups[$g]=courtvoro_footer_links($g);}if(count($groups["teams"])!==30||count($groups["audience"])!==5||count($groups["edition"])!==11||count($groups["help"])!==6||count($groups["explore"])!==5){throw new RuntimeException("Unexpected published footer links");}$sites=[];foreach(get_sites(["number"=>0])as$s){switch_to_blog($s->blog_id);$sites[]=["id"=>(int)$s->blog_id,"theme"=>get_stylesheet(),"version"=>wp_get_theme()->get("Version")];restore_current_blog();}if($sites[1]["theme"]!=="storefront"||$sites[2]["theme"]!=="storefront"){throw new RuntimeException("Other store theme changed");}echo json_encode(["wp"=>get_bloginfo("version"),"wc"=>WC_VERSION,"sites"=>$sites,"groups"=>$groups]);' > "$backup_dir/verification.json"
state > "$backup_dir/after.json"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/auto-apply-release-state.php > "$backup_dir/business-after.json"
python3 - "$backup_dir" <<'PY'
import json,sys
from pathlib import Path
p=Path(sys.argv[1])
assert json.loads((p/'state.json').read_text())==json.loads((p/'after.json').read_text()), 'Store/page/menu settings changed'
before=json.loads((p/'business-before.json').read_text());after=json.loads((p/'business-after.json').read_text())
assert before['network_plugins']==after['network_plugins']
for a,b in zip(before['sites'],after['sites']):
 assert a['id']==b['id'] and a['options']==b['options']
 assert a['cart_page']==b['cart_page'] and a['checkout_page']==b['checkout_page']
 assert a['marked_coupons']==b['marked_coupons'] and a['cards']==b['cards']
print('Menus, pages, settings, coupons and other store themes unchanged.')
PY
docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php";\MutisiteShop\PageCache\Page_Cache::instance()->purge(false,"CourtVoro footer 0.2.32");'
changed=0
docker compose exec -T wordpress rm -rf /var/www/html/wp-content/themes/.cv-footer-staging /var/www/html/wp-content/themes/.cv-footer-previous /tmp/cv-footer-before-hashes.json /tmp/cv-footer-release.tar.gz
printf 'DEPLOYED courtvoro 0.2.32\nBACKUP=%s\n' "$backup_dir"
