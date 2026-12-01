#!/usr/bin/env bash
# Run from an isolated release directory containing the ZIP, manifest and helper.
set -Eeuo pipefail
release=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)
project=/root/wordpress-sites/mutisite-shop
job=/tmp/cve-email-release
cd "$project"
printf '%s  %s\n' '17f393f32198784646ca9dc164b755b05928cbac2d24263abb20f53baa9a3f01' "$release/courtvoro-email-style-1.0.0.zip" | sha256sum -c -
docker compose exec -T wordpress sh -ec 'test ! -e /tmp/cve-email-release; test ! -e /var/www/html/wp-content/plugins/courtvoro-email-style; mkdir -m 700 /tmp/cve-email-release'
docker compose cp "$release/helper.php" "wordpress:$job/helper.php"
docker compose cp "$release/manifest.json" "wordpress:$job/manifest.json"
docker compose cp "$release/courtvoro-email-style-1.0.0.zip" "wordpress:$job/package.zip"
backup=$(mktemp -d "$project/backups/courtvoro-email-style-1.0.0.XXXXXX")
chmod 700 "$backup"
cp "$release/"{helper.php,manifest.json,courtvoro-email-style-1.0.0.zip,deploy-courtvoro-email-style-1.0.0.sh} "$backup/"
run(){ docker compose exec -T wordpress php "$job/helper.php" "$1" "$job"; }
run state > "$backup/before.json"
docker compose cp "$backup/before.json" "wordpress:$job/before.json"
printf 'BACKUP=%s\n' "$backup"
changed=0
finish(){
 code=$?;trap - EXIT
 if [[ "$code" != 0 && "$changed" == 1 ]];then
  echo 'Release failed; restoring original A email configuration.' >&2
  if run rollback > "$backup/rollback.log" 2>&1;then
   docker compose exec -T wordpress rm -rf /var/www/html/wp-content/plugins/courtvoro-email-style
  else echo 'Rollback needs attention; inspect backup logs.' >&2;fi
 fi
 docker compose cp "wordpress:$job/." "$backup/job" || true
 chmod -R go-rwx "$backup"
 printf 'BACKUP=%s\n' "$backup"
 exit "$code"
}
trap finish EXIT
docker compose exec -T wordpress php -r '$dir="/tmp/cve-email-release";$manifest=json_decode(file_get_contents($dir."/manifest.json"),true,512,JSON_THROW_ON_ERROR);$z=new ZipArchive();if($z->open($dir."/package.zip")!==true)throw new RuntimeException("Cannot open ZIP");if($z->numFiles!==count($manifest["files"]))throw new RuntimeException("Unexpected ZIP entries");for($i=0;$i<$z->numFiles;$i++){$n=$z->getNameIndex($i);$relative=substr($n,strlen("courtvoro-email-style/"));if(!str_starts_with($n,"courtvoro-email-style/")||str_contains($n,"..")||!isset($manifest["files"][$relative])||hash("sha256",$z->getFromIndex($i))!==$manifest["files"][$relative])throw new RuntimeException("Unsafe or changed entry");}if(!$z->extractTo($dir."/stage"))throw new RuntimeException("Extract failed");'
docker compose exec -T wordpress sh -ec 'find /tmp/cve-email-release/stage -name "*.php" -exec php -l {} \;'
changed=1
docker compose exec -T wordpress sh -ec 'mv /tmp/cve-email-release/stage/courtvoro-email-style /var/www/html/wp-content/plugins/; chown -R www-data:www-data /var/www/html/wp-content/plugins/courtvoro-email-style'
run apply | tee "$backup/apply.log"
run verify > "$backup/verification.json"
docker compose cp "wordpress:$job/after.json" "$backup/after.json"
docker compose cp "wordpress:$job/production-render.html" "$backup/production-render.html"
python3 - "$backup" <<'PY'
import hashlib,json,subprocess,sys
from pathlib import Path
p=Path(sys.argv[1]);v=json.loads((p/'verification.json').read_text());m=json.loads((p/'manifest.json').read_text())
assert v['logo'].startswith('https://www.courtvoro.com/'),'Logo must use production HTTPS'
data=subprocess.check_output(['curl','-fsSL','--retry','1','--max-time','30',v['logo']])
assert hashlib.sha256(data).hexdigest()==m['files']['assets/courtvoro-logo.png'],'Public Logo differs from reviewed package'
(p/'public-verification.json').write_text(json.dumps({'passed':True,'logo_url':v['logo'],'logo_sha256':hashlib.sha256(data).hexdigest(),'smtp_test_sent':False},indent=2))
print('Production HTML, plugin hashes, public Logo and A-only setting changes verified.')
PY
changed=0
echo 'SUCCESS: CourtVoro Email Style 1.0.0 enabled on A only.'
