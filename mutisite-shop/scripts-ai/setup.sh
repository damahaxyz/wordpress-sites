#!/usr/bin/env bash
set -Eeuo pipefail
source "$(dirname -- "${BASH_SOURCE[0]}")/common.sh"
"${compose[@]}" config --quiet
# Validate in a one-off CLI container before starting services. Never source .env as shell.
"${compose[@]}" --profile tools run --rm --no-deps -T --entrypoint php wpcli /opt/mutisite/scripts-ai/validate-env.php
"${project_dir}/scripts-ai/fetch-packages.sh"
"${project_dir}/scripts-ai/package-page-cache.sh"
"${compose[@]}" up -d --wait --wait-timeout 180 db redis wordpress
"${compose[@]}" --profile tools run --rm -T --entrypoint sh wpcli /opt/mutisite/scripts-ai/install-network.sh
"${compose[@]}" up -d --wait --wait-timeout 120 nginx
wp core is-installed --network
wp site list --fields=blog_id,url
echo 'Multisite + WooCommerce ready. Administrator password is stored in .env.'
