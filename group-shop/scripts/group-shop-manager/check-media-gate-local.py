#!/usr/bin/env python3
"""Local-only pause/restore probe; always restore the exact plugin list in finally."""
import http.client,json,subprocess
from pathlib import Path
from urllib.parse import urlsplit
project=Path(__file__).resolve().parents[2]
private=Path('/private/tmp/group-shop-manager-qa/.identity-private/media-v010')
f=json.loads((private/'fixture.json').read_text());b=json.loads((private/'baseline.json').read_text())
public='/wp-content/uploads/'+next(iter(b['original_files'].values()))['path'].split('/wp-content/uploads/',1)[1]
command=['docker','--context','desktop-linux','compose','--project-directory','/private/tmp/group-shop-manager-qa','--env-file','/private/tmp/group-shop-manager-qa/.qa.env','-f',str(project/'scripts/group-shop-manager/compose.qa.yaml'),'--profile','tools','run','--rm','-T','-v','/private/tmp/group-shop-manager-qa/.identity-private:/gsm-private:rw','wpcli','--allow-root','--skip-plugins','--skip-themes','--user=gsm-admin','--url=http://www.main.local','eval-file','/gsm-tests/media-manager-gate-state.php']
def state(mode):subprocess.run(command+[mode],check=True,stdout=subprocess.DEVNULL,cwd=project)
def status(host,path):
 c=http.client.HTTPConnection('127.0.0.1',18087,timeout=30);c.request('GET',path,headers={'Host':host});r=c.getresponse();code=r.status;r.read();c.close();return code
checks=[]
try:
 state('pause')
 checks.append({'check':'Inactive media plugin denies existing public file','passed':status('www.main.local',public)==404})
 checks.append({'check':'Inactive media plugin denies private file on its own host','passed':status('www.branda.local',urlsplit(f['urls']['a']).path)==404})
finally:
 if (private/'gate-active.json').exists():state('restore')
checks.append({'check':'Restored plugin serves public file','passed':status('www.main.local',public)==200})
checks.append({'check':'Restored plugin serves private file on owner host','passed':status('www.branda.local',urlsplit(f['urls']['a']).path)==200})
checks.append({'check':'Restored plugin rejects foreign host','passed':status('www.brandb.local',urlsplit(f['urls']['a']).path)==404})
result={'passed':sum(x['passed'] for x in checks),'failed':sum(not x['passed'] for x in checks),'checks':checks}
(project/'qa/media-manager-v010/gate.json').write_text(json.dumps(result,indent=2)+'\n')
print(json.dumps(result,indent=2));assert result['failed']==0
