#!/usr/bin/env bash

set -Eeuo pipefail
umask 077

if [[ $# != 1 || ! $1 =~ ^[0-9]{8}T[0-9]{6}Z-[[:alnum:]]{8}$ ]]; then
  echo "Usage: $0 EXPORT_ID" >&2
  exit 2
fi

backup_id=$1
backup_root=${MUTISITE_BACKUP_ROOT:-/srv/backups/mutisite-shop}
config_dir=${MUTISITE_BACKUP_CONFIG_DIR:-/etc/mutisite-backup}
archives=(database.sql.gz wp-content.tar.gz wordpress-core.tar.gz deployment.tar.gz inventory.txt)

exec 9> "$backup_root/incoming/.lock"
flock -n 9
work_dir="$backup_root/incoming/$backup_id"
mkdir -p -- "$work_dir"

sources=()
for path in "${archives[@]}" SHA256SUMS; do
  sources+=("mutisite-source:$backup_id/$path")
done
rsync -t --chmod=F600 --partial-dir=.rsync-partial --rsh="ssh -F '$config_dir/ssh_config'" -- \
  "${sources[@]}" "$work_dir/"

cd -- "$work_dir"
sha256sum -- "${archives[@]}" | cmp - SHA256SUMS
echo "SHA-256 verified for all ${#archives[@]} backup files."

restic -r "$backup_root/restic" --password-file "$config_dir/restic-password" \
  backup --host mutisite-shop --tag full --tag "$backup_id" -- "${archives[@]}" SHA256SUMS
cd -- "$backup_root"
rm -rf -- "$work_dir"
