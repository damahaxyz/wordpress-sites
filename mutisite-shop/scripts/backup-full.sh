#!/usr/bin/env bash

set -Eeuo pipefail
umask 077

if [[ $# != 3 ]]; then
  echo "Usage: $0 PROJECT_DIR EXPORT_DIR EXPORT_GROUP" >&2
  exit 2
fi

project_dir=$(cd -- "$1" && pwd -P)
export_dir=$(cd -- "$2" && pwd -P)
export_group=$3
include_host_nginx=${MUTISITE_BACKUP_INCLUDE_HOST_NGINX:-1}
if [[ $include_host_nginx != 0 && $include_host_nginx != 1 ]]; then
  echo 'MUTISITE_BACKUP_INCLUDE_HOST_NGINX must be 0 or 1.' >&2
  exit 2
fi
cd -- "$project_dir"
source "$project_dir/scripts/common.sh"

work_dir=$(mktemp -d "$export_dir/.pending.XXXXXXXX")
trap 'rm -rf -- "$work_dir"' EXIT
timestamp=$(date -u +'%Y%m%dT%H%M%SZ')
backup_id="$timestamp-${work_dir##*.}"

archives=(database.sql.gz wp-content.tar.gz wordpress-core.tar.gz deployment.tar.gz inventory.txt)
project_paths=(compose.yaml php nginx scripts plugin theme)
for path in scripts-ai nginx-host; do
  if [[ -d $path ]]; then
    project_paths+=("$path")
  fi
done
env_parent=$(cd -- "$(dirname -- "$env_file")" && pwd -P)
env_path="${env_parent%/}/${env_file##*/}"
deployment_paths=()
for path in "${project_paths[@]}"; do
  deployment_paths+=("${project_dir#/}/$path")
done
if [[ $include_host_nginx == 1 ]]; then
  deployment_paths+=(
    etc/nginx/conf.d/mutisite-shop.conf
    etc/nginx/mutisite-shop-cloudflare-geo.inc
    etc/nginx/mutisite-shop-cloudflare-realip.inc
    root/ssl/mutisite-shop/fullchain.pem
    root/ssl/mutisite-shop/privkey.pem
    root/ssl/mutisite-shop-courtvoro/fullchain.pem
    root/ssl/mutisite-shop-courtvoro/privkey.pem
  )
  for path in root/.acme.sh/{a.animecats.online_ecc,www.courtvoro.com_ecc}; do
    if [[ -d /$path ]]; then deployment_paths+=("$path"); fi
  done
fi

printf 'export=%s\nstarted_utc=%s\nsource=%s\narchitecture=%s\nhost_nginx_included=%s\n' \
  "$backup_id" "$timestamp" "$(hostname -s)" "$(uname -m)" "$include_host_nginx" > "$work_dir/inventory.txt"
for service in db wordpress nginx redis; do
  container=$("${compose[@]}" ps -q "$service")
  [[ -n $container ]] || { echo "No running container for $service" >&2; exit 1; }
  read -r image_reference image_id < <(docker inspect --format '{{.Config.Image}} {{.Image}}' "$container")
  image_digests=$(docker image inspect --format '{{join .RepoDigests " "}}' "$image_id")
  printf '%s_image=%s %s %s\n' "$service" "$image_reference" "$image_id" "$image_digests" \
    >> "$work_dir/inventory.txt"
  mounts=$(docker inspect --format '{{range .Mounts}}{{if eq .Type "bind"}}{{println .Source}}{{end}}{{end}}' "$container")
  while IFS= read -r path; do
    case "$path" in
      ''|"$env_path"|"$project_dir"/php/*|"$project_dir"/nginx/*|"$project_dir"/scripts/*|"$project_dir"/scripts-ai/*|"$project_dir"/plugin/*|"$project_dir"/theme/*) ;;
      /*) deployment_paths+=("${path#/}") ;;
      *) echo "Unexpected Docker bind source: $path" >&2; exit 1 ;;
    esac
  done <<< "$mounts"
done
"${compose[@]}" exec -T wordpress php -r \
  'require "/var/www/html/wp-includes/version.php"; echo "wordpress_version=", $wp_version, PHP_EOL;' \
  >> "$work_dir/inventory.txt"

BACKUP_DIR="$work_dir" "$project_dir/scripts/backup.sh" >&2
mv -- "$work_dir"/database-*.sql.gz "$work_dir/database.sql.gz"
mv -- "$work_dir"/wp-content-*.tar.gz "$work_dir/wp-content.tar.gz"
rm -- "$work_dir"/checksums-*.sha256

echo 'Backing up installed WordPress core and deployment configuration...' >&2
"${compose[@]}" exec -T wordpress tar -C /var/www/html --exclude=./wp-content -czf - . \
  > "$work_dir/wordpress-core.tar.gz"
env_staging="$work_dir/.environment"
install -D -m 0600 -- "$env_path" "$env_staging/${env_path#/}"
printf '%s\0' "${deployment_paths[@]}" | sort -zu | \
  tar -czf "$work_dir/deployment.tar.gz" -C / --null --files-from=- \
    -C "$env_staging" -- "${env_path#/}"
rm -rf -- "$env_staging"
tar -tzf "$work_dir/wordpress-core.tar.gz" > /dev/null
tar -tzf "$work_dir/deployment.tar.gz" > /dev/null
printf 'finished_utc=%s\n' "$(date -u +'%Y%m%dT%H%M%SZ')" >> "$work_dir/inventory.txt"

(
  cd -- "$work_dir"
  sha256sum -- "${archives[@]}" > SHA256SUMS
  chgrp -- "$export_group" . "${archives[@]}" SHA256SUMS
  chmod 0640 -- "${archives[@]}" SHA256SUMS
  chmod 0750 -- .
)
mv -T -- "$work_dir" "$export_dir/$backup_id"
printf '%s\n' "$backup_id"
