#!/usr/bin/env bash
# Reviewed A-only deployment; run from a release directory containing the referenced files.
set -Eeuo pipefail
umask 077
release=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)
project=/root/wordpress-sites/mutisite-shop
job=/tmp/courtvoro-service-release
cd "$project"
printf '%s  %s\n' '6307a9556afc8f5f1463a04a4e016e5c9108e605acf4863541040d394c8bec80' "$release/courtvoro-0.2.34.zip" | sha256sum -c -
printf '%s  %s\n' '744aa275ae0250644f8c21910c0668518f4784d2de8f2e11576765f64cea48a5' "$release/manifest.json" | sha256sum -c -
docker compose exec -T wordpress sh -ec 'test ! -e /tmp/courtvoro-service-release; test ! -e /tmp/courtvoro-faq-release; test ! -e /tmp/courtvoro-custom-release; mkdir -m 700 /tmp/courtvoro-service-release /tmp/courtvoro-faq-release /tmp/courtvoro-custom-release'
for name in helper.php publish-courtvoro-faq.php publish-courtvoro-custom.php manifest.json;do docker compose cp "$release/$name" "wordpress:$job/$name";done
docker compose cp "$release/courtvoro-0.2.34.zip" "wordpress:$job/package.zip"
backup=$(mktemp -d "$project/backups/courtvoro-service-pages-0.2.34.XXXXXX")
cp "$release/"{helper.php,publish-courtvoro-faq.php,publish-courtvoro-custom.php,manifest.json,courtvoro-0.2.34.zip,deploy-courtvoro-service-pages-0.2.34.sh} "$backup/"
run(){ docker compose exec -T wordpress php "$job/helper.php" "$1"; }
run state > "$backup/before.json"
docker compose cp "$backup/before.json" "wordpress:$job/before.json"
docker compose cp "$backup/before.json" wordpress:/tmp/courtvoro-faq-release/before.json
docker compose cp "$backup/before.json" wordpress:/tmp/courtvoro-custom-release/before.json
docker compose exec -T wordpress tar -C /var/www/html/wp-content/themes -czf "$job/theme-before.tar.gz" courtvoro
docker compose cp "wordpress:$job/theme-before.tar.gz" "$backup/theme-before.tar.gz"
printf 'BACKUP=%s\n' "$backup"
changed=0
finish(){
 code=$?;trap - EXIT
 if [[ "$code" != 0 && "$changed" == 1 ]];then
  echo 'Release failed; restoring A service pages and the 15 affected theme paths.' >&2
  if run rollback > "$backup/rollback-pages.log" 2>&1;then
   if docker compose exec -T wordpress php -r '
    $d="/tmp/courtvoro-service-release";$m=json_decode(file_get_contents($d."/manifest.json"),true,512,JSON_THROW_ON_ERROR);$base="/var/www/html/wp-content/themes/courtvoro/";
    foreach($m["files"]as$n=>$h){$actual=is_file($base.$n)?hash_file("sha256",$base.$n):null;if($actual!==$h&&$actual!==$m["previous_files"][$n])throw new RuntimeException("Concurrent theme edit: ".$n);}
    $p=new PharData($d."/theme-before.tar.gz");$p->extractTo($d."/restore",null,true);
    foreach(array_merge(["inc/footer.php","template-parts/category-navigation.php","functions.php","style.css"],array_keys($m["files"]))as$n){if(!array_key_exists($n,$m["previous_files"]))continue;$old=$m["previous_files"][$n];if($old===null){if(is_file($base.$n))unlink($base.$n);}else{$bytes=file_get_contents($d."/restore/courtvoro/".$n);if(hash("sha256",$bytes)!==$old)throw new RuntimeException("Invalid backup");$tmp=$base.$n.".rollback";file_put_contents($tmp,$bytes);chmod($tmp,0644);rename($tmp,$base.$n);}}
   ' > "$backup/rollback-files.log" 2>&1;then
    run refresh >> "$backup/rollback-files.log" 2>&1
    run verify-rollback > "$backup/rollback-verification.json" 2>&1 || true
   else echo 'Theme rollback needs attention; inspect backup logs.' >&2;fi
  else echo 'Page rollback needs attention; inspect backup logs.' >&2;fi
 fi
 docker compose cp "wordpress:$job/." "$backup/job" >/dev/null 2>&1 || true
 chmod -R go-rwx "$backup"
 printf 'BACKUP=%s\n' "$backup"
 exit "$code"
}
trap finish EXIT
docker compose exec -T wordpress php -r '
 $d="/tmp/courtvoro-service-release";$m=json_decode(file_get_contents($d."/manifest.json"),true,512,JSON_THROW_ON_ERROR);$z=new ZipArchive();if($z->open($d."/package.zip")!==true)throw new RuntimeException("Invalid ZIP");
 foreach($m["files"]as$n=>$h){if(str_contains($n,"..")||str_starts_with($n,"/"))throw new RuntimeException("Unsafe path");$bytes=$z->getFromName("courtvoro/".$n);if($bytes===false||hash("sha256",$bytes)!==$h)throw new RuntimeException("Invalid release file ".$n);$dest=$d."/stage/".$n;if(!is_dir(dirname($dest)))mkdir(dirname($dest),0755,true);file_put_contents($dest,$bytes);}
 '
docker compose exec -T wordpress sh -ec 'find /tmp/courtvoro-service-release/stage -name "*.php" -exec php -l {} \;'
changed=1
docker compose exec -T wordpress php -r '
 $d="/tmp/courtvoro-service-release";$m=json_decode(file_get_contents($d."/manifest.json"),true,512,JSON_THROW_ON_ERROR);$base="/var/www/html/wp-content/themes/courtvoro/";
 $order=array_merge(array_keys(array_filter($m["previous_files"],static fn($h)=>$h===null)),["functions.php","inc/footer.php","template-parts/category-navigation.php","style.css"]);
 foreach($order as$n){$actual=is_file($base.$n)?hash_file("sha256",$base.$n):null;if($actual!==$m["previous_files"][$n])throw new RuntimeException("Changed live file ".$n);$dest=$base.$n;if(!is_dir(dirname($dest)))mkdir(dirname($dest),0755,true);$tmp=$dest.".release";if(!copy($d."/stage/".$n,$tmp))throw new RuntimeException("Copy failed");chmod($tmp,0644);chown($tmp,"www-data");chgrp($tmp,"www-data");if(!rename($tmp,$dest))throw new RuntimeException("Rename failed");}
 '
docker compose exec -T wordpress php "$job/publish-courtvoro-faq.php" /tmp/courtvoro-faq-release/before.json | tee "$backup/publish-faq.json"
docker compose exec -T wordpress php "$job/publish-courtvoro-custom.php" /tmp/courtvoro-custom-release/before.json | tee "$backup/publish-custom.json"
run refresh | tee "$backup/refresh.log"
run verify > "$backup/verification.json"
docker compose cp "wordpress:$job/after.json" "$backup/after.json"
python3 - "$backup" <<'PY'
import json,subprocess,sys
from pathlib import Path
p=Path(sys.argv[1]);results=[]
def get(path):
 h=p/'headers.tmp';body=p/'body.tmp'
 subprocess.run(['curl','-fsSL','--max-time','45','-D',str(h),'-o',str(body),'https://www.courtvoro.com'+path],check=True)
 headers=h.read_text();html=body.read_text();cache=next((line.split(':',1)[1].strip()for line in headers.splitlines()if line.lower().startswith('x-page-cache:')),None)
 return html,cache
for path,marker in [('/faq/','class="cv-faq-item"'),('/custom-jerseys/','class="cv-custom-select"')]:
 html,first=get(path);html,last=get(path)
 assert html.count(marker)==(40 if path=='/faq/' else 8),(path,'content count')
 assert 'assets/'+('faq.css'if path=='/faq/'else'custom-jerseys.css') in html,(path,'styles')
 assert last=='HIT',(path,last)
 results.append({'path':path,'first_cache':first,'repeat_cache':last,'content_verified':True})
for path in ['/','/shop/','/cart/','/checkout/','/my-account/','/aboutus/','/size-guide/','/product-category/nba-hub-related/custom-jerseys/']:
 html,cache=get(path);assert '<html' in html,(path,'HTML');results.append({'path':path,'cache':cache,'http_ok':True})
(p/'headers.tmp').unlink();(p/'body.tmp').unlink()
(p/'public-verification.json').write_text(json.dumps({'passed':True,'results':results},indent=2))
print('Public pages, scoped styles, eight products, forty answers and repeat HIT verified.')
PY
changed=0
echo 'SUCCESS: FAQ and Custom Jerseys published on A; B/C configuration preserved.'
