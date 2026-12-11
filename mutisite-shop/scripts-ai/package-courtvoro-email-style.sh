#!/usr/bin/env bash
set -Eeuo pipefail
project=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)
cd "$project"
python3 - <<'PY'
from pathlib import Path
import hashlib,json,zipfile
root=Path.cwd(); source=root/'plugin/courtvoro-email-style'
out=root/'runtime/packages/courtvoro-email-style-1.0.0.zip'
out.parent.mkdir(parents=True,exist_ok=True)
files=sorted(p for p in source.rglob('*') if p.is_file())
assert len(files)==7, 'Review changed package contents before releasing'
with zipfile.ZipFile(out,'w',zipfile.ZIP_DEFLATED) as z:
 for file in files:z.write(file,Path(source.name)/file.relative_to(source))
manifest={'version':'1.0.0','archive':str(out.relative_to(root)),'sha256':hashlib.sha256(out.read_bytes()).hexdigest(),'files':{str(p.relative_to(source)):hashlib.sha256(p.read_bytes()).hexdigest() for p in files}}
(root/'qa/email-style-1.0.0/package.json').write_text(json.dumps(manifest,indent=2))
print(out)
print('SHA-256:',manifest['sha256'])
PY
