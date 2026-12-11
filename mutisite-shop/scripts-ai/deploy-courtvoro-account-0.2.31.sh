#!/usr/bin/env bash
# Controlled CourtVoro account theme release. Other stores' themes/configuration are unchanged.
set -Eeuo pipefail
cd /root/wordpress-sites/mutisite-shop
backup_dir=$(mktemp -d /root/wordpress-sites/mutisite-shop/backups/courtvoro-account-0.2.31.XXXXXX)
chmod 700 "$backup_dir"
printf '%s\n' "$backup_dir" > runtime/packages/courtvoro-account-last-backup.txt
docker compose cp runtime/packages/courtvoro-account-before-hashes.json wordpress:/tmp/cv-account-before-hashes.json
docker compose exec -T wordpress php -r '$m=json_decode(file_get_contents("/tmp/cv-account-before-hashes.json"),true,512,JSON_THROW_ON_ERROR);foreach($m as$p=>$h){if(hash_file("sha256","/var/www/html/wp-content/themes/".$p)!==$h){throw new RuntimeException("Concurrent theme change: ".$p);}} echo "Previous theme source verified.\n";'
docker compose exec -T wordpress tar -czf - -C /var/www/html/wp-content/themes courtvoro > "$backup_dir/courtvoro-0.2.30.tar.gz"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/auto-apply-release-state.php > "$backup_dir/state.json"
chmod 600 "$backup_dir"/*
docker compose cp runtime/packages/courtvoro-0.2.31.tar.gz wordpress:/tmp/cv-account-release.tar.gz
docker compose exec -T wordpress sh -ec 'mkdir -p /var/www/html/wp-content/themes/.cv-account-staging/courtvoro; cp -a /var/www/html/wp-content/themes/courtvoro/. /var/www/html/wp-content/themes/.cv-account-staging/courtvoro/; tar -xzf /tmp/cv-account-release.tar.gz -C /var/www/html/wp-content/themes/.cv-account-staging; chown -R www-data:www-data /var/www/html/wp-content/themes/.cv-account-staging/courtvoro'
changed=0
finish(){
 code=$?
 if [[ "$code" != 0 && "$changed" == 1 ]];then
  echo 'Verification failed; restoring previous theme.' >&2
  docker compose exec -T wordpress rm -rf /var/www/html/wp-content/themes/courtvoro
  docker compose exec -T wordpress mv /var/www/html/wp-content/themes/.cv-account-previous /var/www/html/wp-content/themes/courtvoro
  docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php"; wp_clean_themes_cache(true); \MutisiteShop\PageCache\Page_Cache::instance()->purge(false,"Account release rolled back");'
 fi
 exit "$code"
}
trap finish EXIT
changed=1
docker compose exec -T wordpress sh -ec 'mv /var/www/html/wp-content/themes/courtvoro /var/www/html/wp-content/themes/.cv-account-previous; mv /var/www/html/wp-content/themes/.cv-account-staging/courtvoro /var/www/html/wp-content/themes/courtvoro'
docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php"; wp_clean_themes_cache(true); if(wp_get_theme()->get("Version")!=="0.2.31"||!function_exists("courtvoro_account_icon")){throw new RuntimeException("Theme version/integration mismatch");} $sites=[];foreach(get_sites(["number"=>0])as$s){switch_to_blog($s->blog_id);$sites[]=["id"=>(int)$s->blog_id,"theme"=>get_stylesheet(),"version"=>wp_get_theme()->get("Version"),"account"=>wc_get_page_id("myaccount"),"shortcode"=>has_shortcode(get_post(wc_get_page_id("myaccount"))->post_content,"woocommerce_my_account"),"registration"=>get_option("woocommerce_enable_myaccount_registration")];restore_current_blog();} if($sites[1]["theme"]!=="storefront"||$sites[2]["theme"]!=="storefront"){throw new RuntimeException("Unexpected other store theme");} \MutisiteShop\PageCache\Page_Cache::instance()->purge(false,"CourtVoro account 0.2.31");echo json_encode(["wc"=>WC_VERSION,"sites"=>$sites]);' > "$backup_dir/verification.json"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/auto-apply-release-state.php > "$backup_dir/after.json"
python3 - "$backup_dir/state.json" "$backup_dir/after.json" <<'PY'
import json,sys
before,after=[json.load(open(x)) for x in sys.argv[1:]]
assert before['network_plugins']==after['network_plugins']
for a,b in zip(before['sites'],after['sites']):
 assert a['id']==b['id'] and a['options']==b['options']
 assert a['cart_page']==b['cart_page'] and a['checkout_page']==b['checkout_page']
 assert a['marked_coupons']==b['marked_coupons'] and a['cards']==b['cards']
print('Store configuration, coupons, offers and page assignments unchanged.')
PY
docker compose exec -T wordpress rm -rf /var/www/html/wp-content/themes/.cv-account-staging /var/www/html/wp-content/themes/.cv-account-previous /tmp/cv-account-before-hashes.json /tmp/cv-account-release.tar.gz
changed=0
printf 'DEPLOYED courtvoro 0.2.31\nBACKUP=%s\n' "$backup_dir"
