#!/usr/bin/env bash
set -Eeuo pipefail
source "$(dirname -- "${BASH_SOURCE[0]}")/common.sh"
if [[ $# -lt 2 || $# -gt 3 || ! "$1" =~ ^[a-z0-9]+(-[a-z0-9]+)*$ ]]; then
  echo 'Usage: scripts-ai/create-site.sh shop-a "Shop A" [http(s)://mapped-domain]' >&2
  exit 64
fi
if [[ $# -eq 3 && ! "$3" =~ ^https?://[a-z0-9]+([.-][a-z0-9]+)*$ ]]; then
  echo 'Mapped URL must use a hostname without a path, port or trailing slash.' >&2
  exit 64
fi
wp core is-installed --network
site_id="$(wp site create --slug="$1" --title="$2" --porcelain)"
if [[ $# -eq 3 ]]; then
  wp eval-file /opt/mutisite/scripts-ai/map-site.php "$site_id" "$3"
fi
site_url="$(wp site list --site__in="$site_id" --field=url)"
wp --require=/opt/mutisite/scripts-ai/prepare-store.php --url="$site_url" eval-file /opt/mutisite/scripts-ai/configure-site.php
printf 'Store ready: %s\n' "$site_url"
