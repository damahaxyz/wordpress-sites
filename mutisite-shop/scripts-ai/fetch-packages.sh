#!/usr/bin/env bash
set -Eeuo pipefail
source "$(dirname -- "${BASH_SOURCE[0]}")/common.sh"
mkdir -p "$project_dir/runtime/packages"
# Download through the host resolver; some local Docker DNS/proxy setups return
# addresses which WordPress's safe HTTP validation rejects inside containers.
package_specs="$("${compose[@]}" --profile tools config --format json | python3 -c '
import json, sys
e = json.load(sys.stdin)["services"]["wpcli"]["environment"]
for kind, slug, key in [("plugin", "woocommerce", "WOOCOMMERCE_VERSION"), ("plugin", "redis-cache", "REDIS_CACHE_VERSION"), ("theme", "storefront", "STOREFRONT_VERSION")]:
    print(kind, slug, e[key])
')"
while read -r kind slug version; do
  [[ "$version" =~ ^[0-9]+(\.[0-9]+)*$ || "$version" == latest ]] || { echo "Invalid version for $slug" >&2; exit 1; }
  file="$project_dir/runtime/packages/$slug.$version.zip"
  if [[ -s "$file" ]]; then continue; fi
  download_version="$version"
  [[ "$version" != latest ]] || download_version=latest-stable
  tmp="$(mktemp "$project_dir/runtime/packages/.download.XXXXXX")"
  trap 'rm -f -- "$tmp"' EXIT
  curl --fail --location --silent --show-error --retry 2 --connect-timeout 15 --max-time 300 \
    "https://downloads.wordpress.org/$kind/$slug.$download_version.zip" -o "$tmp"
  python3 - "$tmp" "$slug" <<'PY'
import sys, zipfile
with zipfile.ZipFile(sys.argv[1]) as archive:
    if not archive.namelist() or any(not n.startswith(sys.argv[2] + '/') for n in archive.namelist()):
        raise SystemExit('Unexpected package layout')
    if archive.testzip():
        raise SystemExit('Corrupt package')
PY
  chmod 644 "$tmp"
  mv -- "$tmp" "$file"
  trap - EXIT
  echo "Downloaded official package: $slug ($version)"
done <<< "$package_specs"
