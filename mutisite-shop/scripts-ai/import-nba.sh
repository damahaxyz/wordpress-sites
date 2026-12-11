#!/usr/bin/env bash
# Host wrapper to run the Plan A NBA WooCommerce importer inside Docker WP-CLI.
#
# Examples:
#   ./scripts-ai/import-nba.sh http://www.brandy.local setup
#   ./scripts-ai/import-nba.sh http://www.brandy.local check
#   ./scripts-ai/import-nba.sh http://www.brandy.local import sample
#   ./scripts-ai/import-nba.sh http://www.brandy.local import 0 50
#   ./scripts-ai/import-nba.sh http://www.brandy.local verify
set -Eeuo pipefail

export PATH="/usr/local/bin:/opt/homebrew/bin:/Applications/Docker.app/Contents/Resources/bin:${HOME}/.orbstack/bin:${PATH}"
source "$(dirname -- "${BASH_SOURCE[0]}")/common.sh"

if [[ $# -lt 2 ]]; then
  echo "Usage: $0 <site-url> <setup|check|import|verify> [args...]" >&2
  exit 1
fi

SITE_URL="$1"
shift

DATA_DIR="${NBA_CLEAN_DIR:-${project_dir}/data/nba-clean}"
IMAGES_DIR="${NBA_IMAGES_DIR:-/Users/apple/Documents/my/product-catalog/nba-product/images}"

[[ -f "${DATA_DIR}/catalog.json" ]] || { echo "Missing ${DATA_DIR}/catalog.json" >&2; exit 1; }
[[ -d "${IMAGES_DIR}" ]] || { echo "Missing ${IMAGES_DIR}" >&2; exit 1; }

"${compose[@]}" --profile tools run --rm -T \
  -v "${DATA_DIR}:/import/data:ro" \
  -v "${IMAGES_DIR}:/import/images:ro" \
  wpcli wp --url="${SITE_URL}" eval-file /opt/mutisite/scripts-ai/import-nba-plan-a.php "$@"
