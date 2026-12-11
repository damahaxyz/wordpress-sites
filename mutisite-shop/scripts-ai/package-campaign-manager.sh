#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname -- "${BASH_SOURCE[0]}")/.."
python3 - <<'PY'
from pathlib import Path
import hashlib, re, shutil, zipfile
source = Path('plugin/campaign-manager')
version = re.search(r'^ \* Version: (.+)$', (source / 'campaign-manager.php').read_text(), re.M).group(1).strip()
output = Path('runtime/packages'); output.mkdir(parents=True, exist_ok=True)
archive = output / f'campaign-manager-{version}.zip'
with zipfile.ZipFile(archive, 'w', zipfile.ZIP_DEFLATED) as z:
    for path in sorted(source.rglob('*')):
        if path.is_file() and path.name != '.DS_Store':
            z.write(path, path.relative_to(source.parent))
digest = hashlib.sha256(archive.read_bytes()).hexdigest()
archive.with_suffix('.zip.sha256').write_text(f'{digest}  {archive.name}\n')
shutil.copyfile(archive, output / 'campaign-manager.zip')
print(f'{archive}\nSHA-256 {digest}')
PY
