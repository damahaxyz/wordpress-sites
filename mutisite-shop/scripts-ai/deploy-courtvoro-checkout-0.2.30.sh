#!/usr/bin/env bash
# Controlled CourtVoro checkout theme release. Other stores' themes/configuration are unchanged.
set -Eeuo pipefail
cd /root/wordpress-sites/mutisite-shop
backup_dir=$(mktemp -d /root/wordpress-sites/mutisite-shop/backups/courtvoro-checkout-0.2.30.XXXXXX)
chmod 700 "$backup_dir"
printf '%s\n' "$backup_dir" > runtime/packages/courtvoro-checkout-last-backup.txt
docker compose cp runtime/packages/courtvoro-checkout-before-hashes.json wordpress:/tmp/cv-checkout-before-hashes.json
docker compose exec -T wordpress php -r '$m=json_decode(file_get_contents("/tmp/cv-checkout-before-hashes.json"),true,512,JSON_THROW_ON_ERROR);foreach($m as$p=>$h){if(hash_file("sha256","/var/www/html/wp-content/themes/".$p)!==$h){throw new RuntimeException("Concurrent theme change: ".$p);}} echo "Previous theme source verified.\n";'
docker compose exec -T wordpress tar -czf - -C /var/www/html/wp-content/themes courtvoro > "$backup_dir/courtvoro-0.2.29.tar.gz"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/auto-apply-release-state.php > "$backup_dir/state.json"
chmod 600 "$backup_dir"/*
docker compose cp runtime/packages/courtvoro-0.2.30.tar.gz wordpress:/tmp/cv-checkout-release.tar.gz
docker compose exec -T wordpress sh -ec 'mkdir /var/www/html/wp-content/themes/.cv-checkout-staging; tar -xzf /tmp/cv-checkout-release.tar.gz -C /var/www/html/wp-content/themes/.cv-checkout-staging; chown -R www-data:www-data /var/www/html/wp-content/themes/.cv-checkout-staging/courtvoro'
changed=0
finish(){
 code=$?
 if [[ "$code" != 0 && "$changed" == 1 ]];then
  echo 'Verification failed; restoring previous theme.' >&2
  docker compose exec -T wordpress rm -rf /var/www/html/wp-content/themes/courtvoro
  docker compose exec -T wordpress mv /var/www/html/wp-content/themes/.cv-checkout-previous /var/www/html/wp-content/themes/courtvoro
  docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php"; wp_clean_themes_cache(true); \MutisiteShop\PageCache\Page_Cache::instance()->purge(false,"Checkout release rolled back");'
 fi
 exit "$code"
}
trap finish EXIT
changed=1
docker compose exec -T wordpress sh -ec 'mv /var/www/html/wp-content/themes/courtvoro /var/www/html/wp-content/themes/.cv-checkout-previous; mv /var/www/html/wp-content/themes/.cv-checkout-staging/courtvoro /var/www/html/wp-content/themes/courtvoro'
docker compose exec -T wordpress php -r 'require "/var/www/html/wp-load.php"; wp_clean_themes_cache(true); if(wp_get_theme()->get("Version")!=="0.2.30"||!function_exists("courtvoro_is_checkout_form")){throw new RuntimeException("Theme version/integration mismatch");} $sites=[];foreach(get_sites(["number"=>0])as$s){switch_to_blog($s->blog_id);$sites[]=["id"=>(int)$s->blog_id,"theme"=>get_stylesheet(),"version"=>wp_get_theme()->get("Version"),"checkout"=>wc_get_page_id("checkout"),"block"=>has_block("woocommerce/checkout",get_post(wc_get_page_id("checkout")))];restore_current_blog();} if($sites[1]["theme"]!=="storefront"||$sites[2]["theme"]!=="storefront"){throw new RuntimeException("Unexpected other store theme");} \MutisiteShop\PageCache\Page_Cache::instance()->purge(false,"CourtVoro checkout 0.2.30");echo json_encode(["wc"=>WC_VERSION,"sites"=>$sites]);' > "$backup_dir/verification.json"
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
docker compose exec -T wordpress rm -rf /var/www/html/wp-content/themes/.cv-checkout-staging /var/www/html/wp-content/themes/.cv-checkout-previous /tmp/cv-checkout-before-hashes.json /tmp/cv-checkout-release.tar.gz
changed=0
printf 'DEPLOYED courtvoro 0.2.30\nBACKUP=%s\n' "$backup_dir"
