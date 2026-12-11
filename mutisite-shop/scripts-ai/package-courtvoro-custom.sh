#!/usr/bin/env bash
set -Eeuo pipefail
project=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)
cd "$project"
python3 - <<'PY'
from pathlib import Path
import hashlib,json,zipfile,re,tarfile
root=Path.cwd();theme=root/'theme/courtvoro';out=root/'runtime/packages';out.mkdir(parents=True,exist_ok=True)
version=re.search(r'^Version: (.+)$',(theme/'style.css').read_text(),re.M).group(1)
assert version=='0.2.34', 'Do not overwrite an old release with newer source'
archive=out/f'courtvoro-{version}.zip'
with zipfile.ZipFile(archive,'w',zipfile.ZIP_DEFLATED) as z:
 for p in sorted(theme.rglob('*')):
  if p.is_file() and not p.name.startswith('.'):z.write(p,Path('courtvoro')/p.relative_to(theme))
helpers=['publish-courtvoro-custom.php','publish-courtvoro-faq.php']
release=out/f'courtvoro-service-pages-{version}.tar.gz'
with tarfile.open(release,'w:gz') as t:
 t.add(archive,arcname=archive.name)
 for name in helpers:t.add(root/'scripts-ai/container'/name,arcname='scripts/'+name)
m={'version':version,'includes':['Custom Jerseys service page','Standalone FAQ implementation from 0.2.33'],'status':'local acceptance; not deployed','theme_zip_sha256':hashlib.sha256(archive.read_bytes()).hexdigest(),'release_sha256':hashlib.sha256(release.read_bytes()).hexdigest(),'theme_files':{str(p.relative_to(theme)):hashlib.sha256(p.read_bytes()).hexdigest() for p in sorted(theme.rglob('*')) if p.is_file() and not p.name.startswith('.')},'helpers':{n:hashlib.sha256((root/'scripts-ai/container'/n).read_bytes()).hexdigest() for n in helpers}}
(out/f'courtvoro-service-pages-{version}-manifest.json').write_text(json.dumps(m,indent=2))
(root/'qa/custom-0.2.34/package.json').write_text(json.dumps(m,indent=2))
print(archive.name,m['theme_zip_sha256']);print(release.name,m['release_sha256'])
PY
