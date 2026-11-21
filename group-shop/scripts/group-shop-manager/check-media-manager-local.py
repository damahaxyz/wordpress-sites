#!/usr/bin/env python3
"""Exact loopback media ownership, upload and administrator visibility acceptance."""
import http.client,http.cookiejar,json,re,socket,hashlib,secrets
from pathlib import Path
from urllib.parse import urlsplit,urlencode
from urllib.request import Request,build_opener,ProxyHandler,HTTPCookieProcessor,HTTPRedirectHandler
from urllib.error import HTTPError

private=Path('/private/tmp/group-shop-manager-qa/.identity-private/media-v010');f=json.loads((private/'fixture.json').read_text());baseline=json.loads((private/'baseline.json').read_text())
report=Path(__file__).resolve().parents[2]/'qa/media-manager-v010';report.mkdir(parents=True,exist_ok=True)
hosts=['www.main.local','www.branda.local','www.brandb.local','www.brandc.local','www.brande.local','www.brandf.local','www.brandg.local'];checks=[];requests=0
def check(ok,name):checks.append({'check':name,'passed':bool(ok)})
def req(host,path,method='GET',headers=None):
 global requests
 assert host in hosts and path.startswith('/') and not path.startswith('//')
 c=http.client.HTTPConnection('127.0.0.1',18087,timeout=30);c.request(method,path,headers={'Host':host,**(headers or {})});r=c.getresponse();raw=r.read();out=(r.status,{k.lower():v for k,v in r.getheaders()},raw);c.close();requests+=1
 if requests%35==0:print('Verified',requests,'HTTP requests;',sum(not x['passed'] for x in checks),'failures',flush=True)
 return out
def persist():
 (private/'fixture.json').write_text(json.dumps(f));(private/'fixture.json').chmod(0o600)
sample=next(iter(baseline['original_files'].values()));public='/wp-content/uploads/'+sample['path'].split('/wp-content/uploads/',1)[1]
for host in hosts:
 s,h,b=req(host,public);check(s==200 and hashlib.sha256(b).hexdigest()==sample['sha256'],'Public original byte-identical '+host)
 for key,allowed in [('a','www.branda.local'),('b','www.brandb.local')]:
  paths=[urlsplit(f['urls'][key]).path,*f['sizes'][key].values()]
  if key=='a':paths.append(f['backup_url'])
  for path in paths:
   s,h,b=req(host,path);check(s==(200 if host==allowed else 404),'File/derivative host boundary '+host+' '+path)
  path=paths[0]
  s,h,b=req(host,path,'HEAD');check(s==(200 if host==allowed else 404) and not b,'HEAD host boundary '+host+' '+key)
  s,h,b=req(host,path,headers={'Range':'bytes=0-31'});check((s==206 and len(b)==32) if host==allowed else s==404,'Range host boundary '+host+' '+key)
  s,h,b=req(host,path+'?gsm_brand='+str(6 if key=='a' else 7),headers={'X-GSM-Brand':str(6 if key=='a' else 7),'X-Original-URI':public,'GSM_MEDIA_ORIGINAL_URI':public});check(s==(200 if host==allowed else 404),'Headers/query cannot change file host scope '+host+' '+key)
 s,h,b=req(host,f['orphan_url']);check(s==404,'Existing unindexed file denied '+host)
 s,h,b=req(host,'/_gsm_media_auth');check(s==404,'Internal auth URL cannot be called publicly '+host)
s,h,b=req('www.branda.local',urlsplit(f['urls']['a']).path);etag=h.get('etag');s,h,b=req('www.brandb.local',urlsplit(f['urls']['a']).path,headers={'If-None-Match':etag or ''});check(s==404,'Conditional cache request cannot bypass scope')
for host,key,expected in [('www.branda.local','a',200),('www.branda.local','b',404),('www.brandb.local','b',200),('www.main.local','a',404)]:
 s,h,b=req(host,'/wp-json/wp/v2/media/'+str(f[key]));check(s==expected,'Anonymous media REST ID scope '+host+' '+key)

class Redirect(HTTPRedirectHandler):
 def redirect_request(self,req,fp,code,msg,headers,newurl):allowed(newurl);return super().redirect_request(req,fp,code,msg,headers,newurl)
def allowed(url):
 p=urlsplit(url);assert p.scheme=='http' and p.hostname in hosts and p.port in (None,80) and socket.gethostbyname(p.hostname)=='127.0.0.1'
class Client:
 def __init__(self,host):self.base='http://'+host;self.jar=http.cookiejar.CookieJar();self.op=build_opener(ProxyHandler({}),HTTPCookieProcessor(self.jar),Redirect());self.logout=None;self.rest={};self.config={}
 def get(self,path,data=None,headers=None,raw=None):
  global requests
  url=self.base+path;allowed(url);body=raw if raw is not None else urlencode(data,doseq=True).encode() if data is not None else None
  try:
   with self.op.open(Request(url,data=body,headers=headers or {}),timeout=30) as r:out=(r.status,r.read().decode('utf-8','replace'))
  except HTTPError as e:out=(e.code,e.read().decode('utf-8','replace'))
  requests+=1;return out
 def login(self,login,password):
  self.get('/wp-login.php');s,b=self.get('/wp-login.php',{'log':login,'pwd':password,'testcookie':'1','redirect_to':self.base+'/wp-admin/upload.php?page=gsm-media-folders'})
  check(s==200 and 'id="gsm-folder-manager"' in b,'Native folder-manager page '+self.base+' '+('root' if login=='gsm-admin' else login.split('_')[1]))
  import html
  m=re.search(r'href=[\'\"]([^\'\"]*action=logout[^\'\"]*)',b)
  if m:self.logout=html.unescape(m[1])
  if not re.search(r'var gsmMediaManager\s*=',b):raise RuntimeError('Folder manager unavailable: status='+str(s)+' headings='+str(re.findall(r'<h[12][^>]*>(.*?)</h[12]>',b,re.S)))
  self.config=json.loads(re.search(r'var gsmMediaManager\s*=\s*(\{.*?\});',b,re.S)[1])
  native=re.search(r'createNonceMiddleware\(\s*[\'"]([^\'"]+)',b)
  bridge=json.loads(re.search(r'const c=(\{"brand":\d+,"nonce":"[^"]+"\})',b)[1])
  self.rest={'X-WP-Nonce':native[1],'X-GSM-Brand':str(bridge['brand']),'X-GSM-Brand-Nonce':bridge['nonce']}
  import html
  m=re.search(r'href=[\'"]([^\'"]*action=logout[^\'"]*)',b)
  if m:self.logout=html.unescape(m[1])
 def folder(self,task,**data):return self.get('/wp-admin/admin-ajax.php',{'action':'gsm_media_folder','_ajax_nonce':self.config['nonce'],'task':task,**data})
 def upload(self,folder):
  boundary='MediaQA'+secrets.token_hex(10);s,h,png=req('www.branda.local',urlsplit(f['urls']['a']).path)
  fields={'gsm_media_folder':str(folder),'title':'QAMEDIA '+f['suffix']+' HTTP upload'};parts=[]
  for name,value in fields.items():parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{name}"\r\n\r\n{value}\r\n'.encode())
  parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="file"; filename="qamedia-{f["suffix"]}-http.png"\r\nContent-Type: image/png\r\n\r\n'.encode()+png+b'\r\n');parts.append(f'--{boundary}--\r\n'.encode())
  return self.get('/wp-json/wp/v2/media',headers={**self.rest,'Content-Type':'multipart/form-data; boundary='+boundary},raw=b''.join(parts))
clients=[]
try:
 root=Client('www.main.local');clients.append(root);root.login('gsm-admin',Path('/private/tmp/group-shop-manager-qa/.qa-admin-password').read_text().strip())
 admin=Client('www.branda.local');clients.append(admin);admin.login(f['admin']['login'],f['admin']['password'])
 manager=Client('www.branda.local');clients.append(manager);manager.login(f['manager']['login'],f['manager']['password'])
 check(any(x['owner']==7 for x in admin.config['folders']),'Brand Administrator sees B folders')
 check(not any(x['owner']==7 for x in manager.config['folders']),'Shop Manager cannot see B folders')
 check(all(not x['editable'] for x in admin.config['folders'] if x['owner'] in (0,7)),'Global media read does not grant foreign/public edit')
 for client,expected in [(root,200),(admin,200),(manager,404)]:
  s,b=client.get('/wp-json/wp/v2/media/'+str(f['b']),headers=client.rest);check(s==expected,'Authenticated B media metadata scope '+client.base+' '+str(expected))
  s,b=client.get('/wp-json/wp/v2/media?include='+str(f['b']),headers=client.rest);j=json.loads(b);check(s==200 and bool(j)==(expected==200),'Authenticated media list scope '+str(expected))
 for client in [root,admin]:
  s,b=client.folder('get_terms');check(s==200 and json.loads(b)['success'],'Directory AJAX readable for administrator')
 aroot=next(x['id'] for x in admin.config['folders'] if x['owner']==6 and x['root']);broot=next(x['id'] for x in admin.config['folders'] if x['owner']==7 and x['root'])
 s,b=admin.folder('add_folder',parent=aroot,name='QAMEDIA '+f['suffix']+' child');j=json.loads(b);check(s==200 and j['success'],'Brand admin creates own child folder')
 child=next(x['id'] for x in j['data'] if x['name']=='QAMEDIA '+f['suffix']+' child');f['folders'].append(child);persist()
 s,b=admin.folder('add_folder',parent=broot,name='QAMEDIA forbidden');check(s==403,'Brand admin cannot create in B')
 s,b=root.folder('move_folder',id=aroot,id_category=broot);check(s==403,'System brand roots cannot move across scopes')
 s,b=root.folder('move_file',ids=[f['a']],current_category=aroot,id_category=broot);check(s==403,'Cross-root attachment move rejected')
 s,b=root.folder('delete_folder',id=aroot);check(s==403,'System root deletion rejected')
 s,b=root.folder('delete_folder',id=child);check(s==200 and json.loads(b)['success'],'Empty child directory can be deleted');f['folders'].remove(child);persist()
 s,b=admin.upload(aroot);j=json.loads(b);check(s==201 and j.get('id'),'Real multipart upload to own folder')
 if s==201:
  new=j['id'];f['attachments'].append(new);persist();check(j.get('source_url','').startswith('http://www.branda.local/'),'Uploaded image uses owner-domain URL');s,h,data=req('www.brandb.local',urlsplit(j['source_url']).path);check(s==404,'New uploaded image denied on B')
 s,b=admin.upload(broot);check(s==403,'Real upload to foreign folder rejected before write')
 s,b=admin.get('/wp-json/wp/v2/media/'+str(f['b']),data={'alt_text':'forged'},headers=admin.rest);check(s in (401,403),'Cross-brand media edit denied despite global read')
 s,b=admin.get('/wp-admin/admin-ajax.php',{'action':'gsm_media_folder','task':'add_folder','parent':aroot,'name':'forged','_ajax_nonce':'invalid'});check(s==403,'Folder mutations require valid nonce')
finally:
 for client in clients:
  if client.logout:
   allowed(client.logout)
   try:
    with client.op.open(client.logout,timeout=20) as r:r.read()
   except Exception:pass
result={'passed':sum(x['passed'] for x in checks),'failed':sum(not x['passed'] for x in checks),'http_requests':requests,'checks':checks}
(report/'http.json').write_text(json.dumps(result,ensure_ascii=False,indent=2)+'\n');(report/'runtime.json').write_text(json.dumps({'passed':len(f['checks']),'checks':f['checks']},ensure_ascii=False,indent=2)+'\n')
print(json.dumps({k:result[k] for k in ['passed','failed','http_requests']},indent=2));print([x['check'] for x in checks if not x['passed']]);assert result['failed']==0
