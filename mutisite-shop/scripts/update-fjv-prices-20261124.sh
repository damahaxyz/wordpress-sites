#!/usr/bin/env bash
# Fixed-plan A-store price update; upload alongside helper.php and plan.json.
set -Eeuo pipefail
release_root=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)
project=/root/wordpress-sites/mutisite-shop
job=/tmp/fjv-price-update-20261124
cd "$project"
test "$(sha256sum "$release_root/plan.json" | cut -d ' ' -f 1)" = 6f551934bef9ce89444aba7ed64a4463378a18377113f8bd5d21d3e485aa889e
backup_dir=$(mktemp -d "$project/backups/fjv-prices-20261124.XXXXXX")
chmod 700 "$backup_dir"
cp "$release_root/plan.json" "$release_root/helper.php" "$release_root/update-fjv-prices-20261124.sh" "$backup_dir/"
printf 'BACKUP=%s\n' "$backup_dir"
docker compose exec -T wordpress sh -ec 'test ! -e /tmp/fjv-price-update-20261124; mkdir -m 700 /tmp/fjv-price-update-20261124'
docker compose cp "$release_root/helper.php" "wordpress:$job/helper.php"
docker compose cp "$release_root/plan.json" "wordpress:$job/plan.json"
docker compose exec -T wordpress php -l "$job/helper.php"
run_job() { docker compose exec -T wordpress php -d memory_limit=768M "$job/helper.php" "$1" "$job"; }
run_job prepare | tee "$backup_dir/prepare.log"
docker compose cp "wordpress:$job/before.json" "$backup_dir/before.json"
test -s "$backup_dir/before.json"
changed=0
finish() {
 code=$?
 trap - EXIT
 if [[ "$code" != 0 && "$changed" == 1 ]]; then
  echo 'Update failed; restoring original fixed-snapshot prices.' >&2
  if run_job rollback > "$backup_dir/rollback.log" 2>&1; then
   run_job finish > "$backup_dir/recovery-cache.log" 2>&1 || echo 'Cache restoration needs attention.' >&2
  else
   echo 'Rollback stopped; keep A page cache bypassed and inspect backup logs.' >&2
  fi
 fi
 docker compose cp "wordpress:$job/." "$backup_dir/job" || true
 printf 'BACKUP=%s\n' "$backup_dir"
 exit "$code"
}
trap finish EXIT
changed=1
run_job apply | tee "$backup_dir/apply.log"
run_job verify | tee "$backup_dir/verify.log"
run_job finish | tee "$backup_dir/finish.log"
changed=0
docker compose cp "wordpress:$job/." "$backup_dir/job"
chmod -R go-rwx "$backup_dir"
echo 'SUCCESS: FJV prices updated and verified; A cache refreshed.'
