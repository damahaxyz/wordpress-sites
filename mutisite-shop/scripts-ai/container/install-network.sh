#!/usr/bin/env sh
set -eu
if ! wp --skip-plugins --skip-themes core is-installed --network >/dev/null 2>&1; then
    export WORDPRESS_MULTISITE=0
    if wp --skip-plugins --skip-themes core is-installed >/dev/null 2>&1; then
        echo 'Existing single-site database detected. Back up and migrate explicitly; setup will not convert it.' >&2
        exit 1
    fi
    set -- core multisite-install --url="$NETWORK_URL" --title="$NETWORK_TITLE" \
        --admin_user="$WP_ADMIN_USER" --admin_email="$WP_ADMIN_EMAIL" --admin_password="$WP_ADMIN_PASSWORD" --skip-email --skip-config
    if [ "$SUBDOMAIN_INSTALL" = 1 ]; then set -- "$@" --subdomains; fi
    wp "$@"
    export WORDPRESS_MULTISITE=1
fi
wp eval-file /opt/mutisite/scripts-ai/check-network.php
if ! wp plugin is-installed woocommerce; then wp plugin install "/opt/mutisite/packages/woocommerce.$WOOCOMMERCE_VERSION.zip"; fi
if ! wp plugin is-installed redis-cache; then wp plugin install "/opt/mutisite/packages/redis-cache.$REDIS_CACHE_VERSION.zip"; fi
wp plugin activate woocommerce redis-cache --network
wp redis enable
if ! wp plugin is-installed page-cache-plugin; then wp plugin install /opt/mutisite/packages/page-cache-plugin.zip; fi
wp plugin activate page-cache-plugin --network
if ! wp theme is-installed storefront; then wp theme install "/opt/mutisite/packages/storefront.$STOREFRONT_VERSION.zip"; fi
wp theme enable storefront --network
# Configure only the main site here; other stores keep their own settings.
wp --url="$NETWORK_URL" eval-file /opt/mutisite/scripts-ai/configure-site.php
