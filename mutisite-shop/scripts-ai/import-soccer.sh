#!/usr/bin/env bash
# Host wrapper to run the Soccer WooCommerce importer inside Docker WP-CLI.
#
# Examples:
#   ./scripts/import-soccer.sh https://www.jerseysmiths.com setup
#   ./scripts/import-soccer.sh https://www.jerseysmiths.com check
#   ./scripts/import-soccer.sh https://www.jerseysmiths.com import 0 50
#   ./scripts/import-soccer.sh https://www.jerseysmiths.com verify
set -Eeuo pipefail

export PATH="/usr/local/bin:/opt/homebrew/bin:/Applications/Docker.app/Contents/Resources/bin:${HOME}/.orbstack/bin:${PATH}"
source "$(dirname -- "${BASH_SOURCE[0]}")/common.sh"

if [[ $# -lt 2 ]]; then
  echo "Usage: $0 <site-url> <setup|check|import|verify> [args...]" >&2
  exit 1
fi

SITE_URL="$1"
shift

DATA_DIR="${SOCCER_DATA_DIR:-${project_dir}/data/soccer-wave1}"
IMAGES_DIR="${SOCCER_IMAGES_DIR:-${DATA_DIR}/images}"

[[ -f "${DATA_DIR}/catalog.json" ]] || { echo "Missing ${DATA_DIR}/catalog.json" >&2; exit 1; }
[[ -d "${IMAGES_DIR}" ]] || { echo "Missing ${IMAGES_DIR}" >&2; exit 1; }

"${compose[@]}" --profile tools run --rm -T \
  -v "${DATA_DIR}:/import/data:ro" \
  -v "${IMAGES_DIR}:/import/images:ro" \
  wpcli wp --url="${SITE_URL}" eval-file /opt/mutisite/scripts/import-soccer-products.php "$@"
