#!/usr/bin/env bash
set -Eeuo pipefail
project=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)
cd "$project"
python3 - <<'PY'
from pathlib import Path
import hashlib,json,tarfile,zipfile
root=Path.cwd();theme=root/'theme/courtvoro';out=root/'runtime/packages';out.mkdir(parents=True,exist_ok=True)
files=['functions.php','style.css','inc/faq.php','page-templates/faq.php','content/faq.html','data/faq.json','assets/faq.css','assets/faq.js']
zip_path=out/'courtvoro-0.2.33.zip'
with zipfile.ZipFile(zip_path,'w',zipfile.ZIP_DEFLATED) as z:
 for p in sorted(theme.rglob('*')):
  if p.is_file():z.write(p,Path('courtvoro')/p.relative_to(theme))
partial=out/'courtvoro-faq-0.2.33.tar.gz'
with tarfile.open(partial,'w:gz') as t:
 for name in files:t.add(theme/name,arcname='courtvoro/'+name)
before={}
with tarfile.open(root/'qa/faq-0.2.33/local-theme-before.tar.gz') as t:
 for name in files:
  try:before[name]=hashlib.sha256(t.extractfile('courtvoro/'+name).read()).hexdigest()
  except KeyError:before[name]=None
source=json.loads((root/'qa/faq-0.2.33/production-source.json').read_text())
m={'version':'0.2.33','previous_version':'0.2.32','faq_id':source['pages']['faq']['id'],'reviewed_faq_sha256':hashlib.sha256(source['pages']['faq']['content'].encode()).hexdigest(),'zip_sha256':hashlib.sha256(zip_path.read_bytes()).hexdigest(),'partial_sha256':hashlib.sha256(partial.read_bytes()).hexdigest(),'files':{n:hashlib.sha256((theme/n).read_bytes()).hexdigest() for n in files},'previous_files':before}
(out/'courtvoro-faq-0.2.33-manifest.json').write_text(json.dumps(m,indent=2))
(root/'qa/faq-0.2.33/package.json').write_text(json.dumps(m,indent=2))
print('ZIP:',zip_path.name,m['zip_sha256'])
print('FAQ files:',len(files),'Partial archive:',m['partial_sha256'])
PY
