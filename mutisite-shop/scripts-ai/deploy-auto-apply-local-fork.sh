#!/usr/bin/env bash
# Run on the production host after local acceptance. Ships no fixture/test data.
set -Eeuo pipefail
cd /root/wordpress-sites/mutisite-shop
slug=auto-apply-coupons-by-smart-coupons-for-woocommerce
bundle=runtime/packages/auto-apply-coupons-1.2.0-local.1.tar.gz
[[ -f "$bundle" ]]
backup_dir=$(mktemp -d /root/wordpress-sites/mutisite-shop/backups/auto-apply-1.2.0.XXXXXX)
chmod 700 "$backup_dir"
printf '%s\n' "$backup_dir" > runtime/packages/auto-apply-last-backup.txt
# Exact old code and configuration are retained for rollback, including the obsolete bridge.
docker compose exec -T wordpress tar -czf - -C /var/www/html/wp-content/plugins "$slug" mutisite-promotions > "$backup_dir/plugins.tar.gz"
docker compose exec -T wordpress cat /var/www/html/wp-content/mu-plugins/mutisite-auto-apply-compat.php > "$backup_dir/mutisite-auto-apply-compat.php"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/auto-apply-release-state.php > "$backup_dir/state.json"
chmod 600 "$backup_dir"/*
# Fail before touching live code if the installed rules have changed since the approved assessment.
python3 - "$backup_dir/state.json" <<'PY'
import json,sys
s=json.load(open(sys.argv[1]))
a=next(x for x in s['sites'] if x['id']==1)
assert a['options']['sa_aacscwc_auto_apply_coupons'] in (None,'',False), 'Existing upstream selection changed; re-evaluate first'
assert set(map(int,a['marked_coupons']))=={47376,47377}, 'Automatic coupon selection changed'
assert a['marked_coupons']['47376']['amount']=='15' and a['marked_coupons']['47376']['minimum']=='99' and a['marked_coupons']['47376']['maximum']=='198.99'
assert a['marked_coupons']['47377']['amount']=='20' and a['marked_coupons']['47377']['minimum']=='199'
assert all(not x['marked_coupons'] for x in s['sites'] if x['id']!=1), 'Other stores now have automatic coupons; re-evaluate'
PY
docker compose cp "$bundle" wordpress:/tmp/aac-release.tar.gz
docker compose cp "$backup_dir/state.json" wordpress:/tmp/aac-before-state.json
docker compose exec -T wordpress sh -ec 'mkdir -p /tmp/aac-staging; tar -xzf /tmp/aac-release.tar.gz -C /tmp/aac-staging'
# Keep frontend requests out of the brief code/configuration transition.
docker compose exec -T wordpress php -r 'file_put_contents("/var/www/html/.maintenance", "<?php \$upgrading = ".time()."; ?>");'
changed=0
finish() {
  result=$?
  trap - EXIT
  if (( result != 0 && changed == 1 )); then
    echo 'Verification failed; restoring previous plugin code and configuration.' >&2
    docker compose exec -T wordpress sh -ec 'rm -rf /var/www/html/wp-content/plugins/auto-apply-coupons-by-smart-coupons-for-woocommerce'
    docker compose exec -T wordpress tar -xzf /tmp/aac-old-plugins.tar.gz -C /var/www/html/wp-content/plugins
    docker compose cp "$backup_dir/mutisite-auto-apply-compat.php" wordpress:/var/www/html/wp-content/mu-plugins/mutisite-auto-apply-compat.php
    docker compose exec -T wordpress chmod 644 /var/www/html/wp-content/mu-plugins/mutisite-auto-apply-compat.php
    docker compose exec -T wordpress php /opt/mutisite/scripts-ai/rollback-auto-apply-local-fork.php /tmp/aac-before-state.json
  fi
  docker compose exec -T wordpress rm -f /var/www/html/.maintenance
  exit "$result"
}
trap finish EXIT
docker compose cp "$backup_dir/plugins.tar.gz" wordpress:/tmp/aac-old-plugins.tar.gz
docker compose exec -T wordpress php -r 'file_put_contents("/var/www/html/.maintenance", "<?php \$upgrading = " . time() . ";");'
changed=1
docker compose exec -T wordpress php -r 'file_put_contents("/var/www/html/.maintenance", "<?php \$upgrading = ".time().";");'
docker compose exec -T wordpress php -r 'require "/opt/mutisite/scripts-ai/auto-apply-release-bootstrap.php"; require_once ABSPATH."wp-admin/includes/plugin.php"; deactivate_plugins("mutisite-promotions/mutisite-promotions.php",false,true);'
docker compose exec -T wordpress sh -ec 'mv /var/www/html/wp-content/plugins/auto-apply-coupons-by-smart-coupons-for-woocommerce /tmp/aac-upstream-original; mv /tmp/aac-staging/auto-apply-coupons-by-smart-coupons-for-woocommerce /var/www/html/wp-content/plugins/; chown -R www-data:www-data /var/www/html/wp-content/plugins/auto-apply-coupons-by-smart-coupons-for-woocommerce'
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/migrate-auto-apply-local-fork.php > "$backup_dir/migration.log"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/verify-auto-apply-release.php > "$backup_dir/verification.json"
docker compose exec -T wordpress php /opt/mutisite/scripts-ai/auto-apply-release-state.php > "$backup_dir/after.json"
python3 - "$backup_dir/state.json" "$backup_dir/after.json" <<'PY'
import json,sys
before,after=[json.load(open(p)) for p in sys.argv[1:]]
assert 'mutisite-promotions/mutisite-promotions.php' not in after['network_plugins']
for a,b in zip(before['sites'],after['sites']):
    assert a['id']==b['id'] and a['marked_coupons']==b['marked_coupons'], 'Native coupon data changed'
    assert a['cards']==b['cards'], 'Store offer display changed'
    for k in ('stylesheet','woocommerce_currency','woocommerce_coming_soon','active_plugins'):
        assert a['options'][k]==b['options'][k], 'Unrelated store option changed: '+k
    assert b['options']['sa_aacscwc_auto_apply_coupons']==([47376,47377] if b['id']==1 else [])
    assert not b['old_cron'], 'Old promotion cron remains'
print('Native coupons, storefront offers, other-store settings and migration verified.')
PY
# Remove obsolete plugin and bridge only after successful verification; backups remain private.
docker compose exec -T wordpress rm -rf /var/www/html/wp-content/plugins/mutisite-promotions
docker compose exec -T wordpress rm -f /var/www/html/wp-content/mu-plugins/mutisite-auto-apply-compat.php
docker compose exec -T wordpress rm -rf /tmp/aac-staging /tmp/aac-upstream-original /tmp/aac-release.tar.gz /tmp/aac-old-plugins.tar.gz /tmp/aac-before-state.json
changed=0
printf 'DEPLOYED 1.2.0-local.1\nBACKUP=%s\n' "$backup_dir"
