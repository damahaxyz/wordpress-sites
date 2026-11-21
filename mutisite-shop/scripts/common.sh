#!/usr/bin/env bash
set -Eeuo pipefail
project_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
env_file="${MUTISITE_ENV_FILE:-${project_dir}/.env}"
[[ -f "$env_file" ]] || { echo 'Run scripts/init-env.sh first.' >&2; exit 1; }
compose=(docker compose --project-directory "$project_dir" --env-file "$env_file" -f "$project_dir/compose.yaml")
wp() { "${compose[@]}" --profile tools run --rm -T wpcli wp "$@"; }
