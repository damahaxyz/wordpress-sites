#!/usr/bin/env bash

set -Eeuo pipefail

verify_data=false
if [[ ${1:-} == --verify-data ]]; then
  verify_data=true
  shift
fi
if [[ $# -gt 1 || ($# == 1 && ! $1 =~ ^[0-9]{8}T[0-9]{6}Z-[[:alnum:]]{8}$) ]]; then
  echo "Usage: $0 [--verify-data] [EXPORT_ID]" >&2
  exit 2
fi

ssh_options=(
  -o BatchMode=yes -o ConnectTimeout=15 -o ConnectionAttempts=2
  -o StrictHostKeyChecking=yes -o UpdateHostKeys=no
  -o ServerAliveInterval=15 -o ServerAliveCountMax=4
)
source_host=${MUTISITE_SOURCE_SSH:-root@mutisite-shop}
backup_host=${MUTISITE_BACKUP_SSH:-root@site}
export_root=/var/lib/mutisite-backup/export
scripts=/usr/local/libexec/mutisite-backup

backup_id=${1:-}
if [[ -z $backup_id ]]; then
  include_host_nginx=${MUTISITE_BACKUP_INCLUDE_HOST_NGINX:-1}
  if [[ $include_host_nginx != 0 && $include_host_nginx != 1 ]]; then
    echo 'MUTISITE_BACKUP_INCLUDE_HOST_NGINX must be 0 or 1.' >&2
    exit 2
  fi
  backup_id=$(ssh "${ssh_options[@]}" -- "$source_host" \
    env "MUTISITE_BACKUP_INCLUDE_HOST_NGINX=$include_host_nginx" \
    flock -n /var/lib/mutisite-backup/export.lock "$scripts/backup-full.sh" \
    /root/wordpress-sites/mutisite-shop "$export_root" mutisite-backup)
fi
[[ $backup_id =~ ^[0-9]{8}T[0-9]{6}Z-[[:alnum:]]{8}$ ]] || {
  echo 'Unexpected production export ID.' >&2
  exit 1
}

printf 'Production export: %s\n' "$backup_id"
ssh "${ssh_options[@]}" -- "$backup_host" "$scripts/backup-receive.sh" "$backup_id"
if $verify_data; then
  ssh "${ssh_options[@]}" -- "$backup_host" restic \
    -r /srv/backups/mutisite-shop/restic --password-file /etc/mutisite-backup/restic-password \
    check --read-data
fi

ssh "${ssh_options[@]}" -- "$source_host" sh -s -- "$export_root/$backup_id" <<'REMOTE'
set -eu
bundle=$1
for path in database.sql.gz wp-content.tar.gz wordpress-core.tar.gz deployment.tar.gz inventory.txt SHA256SUMS; do
  rm -f -- "$bundle/$path"
done
rmdir -- "$bundle"
REMOTE
printf 'Backup stored on %s: %s\n' "$backup_host" "$backup_id"
