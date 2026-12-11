#!/usr/bin/env bash
set -Eeuo pipefail
project_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
python3 - "$project_dir" <<'PY'
from pathlib import Path
import hashlib,re,shutil,sys,tarfile,zipfile
root=Path(sys.argv[1]); source=root/'plugin'/'page-cache-plugin'; packages=root/'runtime'/'packages'
packages.mkdir(parents=True,exist_ok=True)
target=packages/'page-cache-plugin.zip'
def allowed(file): return '__pycache__' not in file.parts and file.suffix != '.pyc'
configs=[root/'nginx/nginx.conf',root/'nginx/conf.d/default.conf',root/'nginx/conf.d/page-cache.conf']
admin_ip_configs=[root/'nginx/conf.d/admin-ip.conf',root/'nginx/admin-ip/fastcgi/parameters.conf',root/'nginx/admin-ip/trusted-proxies.conf']
admin_ip_plugin=root/'plugin/admin-ip-allowlist'
with zipfile.ZipFile(target.with_suffix('.tmp'), 'w', zipfile.ZIP_DEFLATED) as archive:
 for file in sorted(source.rglob('*')):
  if file.is_file() and allowed(file):archive.write(file,file.relative_to(source.parent))
 for file in [*configs,*admin_ip_configs]:archive.write(file,Path('page-cache-plugin/nginx/examples')/file.relative_to(root/'nginx'))
target.with_suffix('.tmp').replace(target)
version=re.search(r'^ \* Version: (.+)$',(source/'page-cache-plugin.php').read_text(),re.M).group(1).strip()
versioned=packages/f'page-cache-plugin-{version}.zip'
shutil.copyfile(target,versioned)
bundle=packages/'page-cache-deploy.tar.gz'
setup_files = [
    'scripts/common.sh', 'scripts-ai/common.sh', 'scripts-ai/setup.sh', 'scripts-ai/fetch-packages.sh',
    'scripts-ai/package-page-cache.sh', 'scripts-ai/container/install-network.sh',
    'scripts-ai/container/check-network.php', 'scripts-ai/container/configure-site.php',
    'scripts-ai/container/validate-env.php',
]
origin_files = ['nginx/startup/40-mutisite-origin-options.sh', 'nginx/origin-tls/http.conf', 'nginx/origin-tls/server.conf']
paths=[root/'compose.yaml',*configs,*admin_ip_configs,admin_ip_plugin/'admin-ip-allowlist.php',admin_ip_plugin/'README.md',root/'DEPLOYMENT.md',root/'README.md',root/'docs/PAGE-CACHE-ANALYSIS.md',target]
paths += [root / file for file in setup_files + origin_files]
paths+=[root/'plugin',source]+sorted(source.rglob('*'))
with tarfile.open(bundle.with_suffix('.tmp'),'w:gz') as archive:
 for file in paths:
  if allowed(file):archive.add(file,arcname=str(file.relative_to(root)),recursive=False)
bundle.with_suffix('.tmp').replace(bundle)
checks=[]
for file in [target,versioned,bundle]:
 digest=hashlib.sha256(file.read_bytes()).hexdigest();checks.append(f'{digest}  {file.name}');print(checks[-1])
(packages/'page-cache-checksums.sha256').write_text('\n'.join(checks)+'\n')
PY
