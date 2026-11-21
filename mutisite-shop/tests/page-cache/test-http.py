#!/usr/bin/env python3
"""Real local FastCGI cache tests. Uses only recorded fixtures; restores options and global OFF."""
import http.client
import json
import os
from pathlib import Path
import subprocess
import time
import urllib.parse

ROOT=Path(__file__).resolve().parents[2]
OUT=ROOT/'qa/page-cache';OUT.mkdir(parents=True,exist_ok=True)
ENV=dict(os.environ,PAGE_CACHE_ENABLED='1')
CHECKS=[]


def command(args,env=ENV):
    result=subprocess.run(args,cwd=ROOT,env=env,text=True,capture_output=True,timeout=120)
    if result.returncode:raise RuntimeError('Command failed: '+' '.join(args)+'\n'+result.stdout+'\n'+result.stderr)
    return result.stdout


def wp(*args):
    return command(['docker','compose','--profile','tools','run','--rm','-T','-v',str(ROOT/'tests/page-cache')+':/pcp-tests:ro','wpcli','wp',*args])


def fixture(mode):return wp('eval-file','/pcp-tests/fixture.php',mode)


def get(url,method='GET',headers=None):
    parsed=urllib.parse.urlsplit(url)
    connection=http.client.HTTPConnection('127.0.0.1',8087,timeout=35)
    connection.request(method,parsed.path+('?' + parsed.query if parsed.query else ''),headers={'Host':parsed.netloc,'User-Agent':'PageCache-QA',**(headers or {})})
    response=connection.getresponse();data=response.read().decode('utf8','replace');h={k.lower():v for k,v in response.getheaders()};status=response.status;connection.close()
    return status,h,data


def check(value,name):
    if not value:raise AssertionError(name)
    CHECKS.append(name);print('PASS '+name,flush=True)


def warm(url,marker):
    last=None
    for attempt in range(15):
        last=get(url)
        if last[0]==200 and marker in last[2] and last[1].get('x-page-cache')=='HIT':return last
        time.sleep(1)
    raise AssertionError('No HIT: '+url+' '+repr(last[:2]))


def wait_bypass(url):
    for attempt in range(15):
        r=get(url)
        if r[1].get('x-page-cache')=='BYPASS':return r
        time.sleep(1)
    raise AssertionError('Expected BYPASS: '+url+' '+repr(r[:2]))


def workers():
    output=command(['docker','compose','exec','-T','nginx','ps','-o','pid,args'])
    return sorted(line.split()[0] for line in output.splitlines() if 'nginx: worker process' in line)


def generations():
    return {row['site_id']:row['generation'] for row in json.loads(wp('page-cache','status','--all','--format=json'))}


prepared=False
try:
    command(['docker','compose','up','-d','--wait','--wait-timeout','120','wordpress','nginx'])
    state=json.loads(fixture('prepare').splitlines()[-1]);prepared=True
    (OUT/'fixture.json').write_text(json.dumps(state,indent=2))
    a=state['sites']['1']['url'];b=state['sites']['2']['url'];sub=state['sub_url']
    wp('page-cache','purge','--all')
    # HEAD can read existing GET data, but must never populate an empty GET cache entry.
    get(a,method='HEAD');r=warm(a,'PCP-PUBLIC-1-VERSION-1')
    check(r[1]['x-page-cache']=='HIT','Anonymous public page becomes HIT after HEAD-first request')
    check('nosniff'==r[1].get('x-content-type-options'),'Cache responses retain security headers')
    check(get(a,method='HEAD')[1].get('x-page-cache')=='HIT','HEAD can read existing GET cache')
    for label,url in [('Homepage',state['home_url']),('Shop page',state['shop_url']),('Product category page',state['category_url'])]:
        warm(url,'' if label=='Homepage' else 'PCP QA Stock');check(True,label+' becomes HIT for anonymous visitors')
    warm(b,'PCP-PUBLIC-2-VERSION-1');check(True,'Different domain serves B content and caches independently')
    warm(sub,'PCP-SUBSITE-VERSION-1');check(True,'Subdirectory site is resolved before root site')
    for headers,label in [({'Cookie':'wordpress_logged_in_test=1'},'WordPress login cookie'),({'Cookie':'wp_woocommerce_session_test=1'},'WooCommerce session cookie'),({'Cookie':'currency=EUR'},'Unknown personalization cookie'),({'Authorization':'Basic dGVzdDppbnZhbGlk'},'Authorization'),({'Cache-Control':'no-cache'},'Client no-cache'),({'Range':'bytes=0-20'},'Range')]:
        check(get(a,headers=headers)[1].get('x-page-cache')=='BYPASS',label+' bypasses existing cache')
    check(get(a,method='POST')[1].get('x-page-cache')=='BYPASS','POST bypasses existing cache')
    check(get(a+'?utm_source=qa')[1].get('x-page-cache')=='BYPASS','All query strings bypass cache')
    for url,label in [(state['private_url'],'Custom WooCommerce account URL'),('http://www.brandx.local/cart/','Cart'),('http://www.brandx.local/checkout/','Checkout'),('http://www.brandx.local/wp-json/','WordPress REST'),('http://www.brandx.local/wp-json/wc/v3/products','WooCommerce REST')]:
        check(get(url)[1].get('x-page-cache')=='BYPASS',label+' bypasses cache')
    for label,url in [('Password page',state['password_url']),('404','http://www.brandx.local/'+state['slug']+'-missing/')]:
        first=get(url);second=get(url);check(first[1].get('x-page-cache')!='HIT' and second[1].get('x-page-cache')!='HIT',label+' never becomes HIT')
    pids=workers();before=generations();fixture('change');after=generations()
    check(after[1]!=before[1] and after[2]==before[2],'A content update changes only A generation')
    fresh=get(a);check(fresh[1].get('x-page-cache')=='MISS' and 'PCP-PUBLIC-1-VERSION-2' in fresh[2],'First request after update immediately uses new version without waiting for a watcher')
    warm(a,'PCP-PUBLIC-1-VERSION-2');check(True,'Edited page replaces cached HTML')
    check(bool(pids) and pids==workers(),'Product/content invalidation does not reload Nginx workers')
    check(get(b)[1].get('x-page-cache')=='HIT','B stays HIT after A purge')
    before=generations();fixture('stock');after=generations();check(after[1]!=before[1] and after[2]==before[2],'WooCommerce stock update invalidates only its store')
    fixture('price');gen=generations()[1]
    for label,url in [('Homepage',state['home_url']),('Shop page',state['shop_url']),('Category page',state['category_url'])]:
        updated=get(url);check(updated[1].get('x-page-cache')=='MISS' and updated[1].get('x-page-cache-version','').endswith(gen),label+' automatically invalidates after a product price change')
        if label!='Homepage':check('75.00' in updated[2],label+' renders the new product price')
    before=generations();fixture('scheduled-sale');check(generations()[1]!=before[1],'Scheduled sale invalidates the store')
    before=generations();fixture('metadata');check(generations()[1]!=before[1],'Native display metadata edits invalidate the store')
    warm(a,'PCP-PUBLIC-1-VERSION-2');fixture('corrupt-state');check(get(a)[1].get('x-page-cache')=='BYPASS','Malformed site state bypasses existing cached HTML')
    check(get(b)[1].get('x-page-cache')=='HIT','Malformed A state does not disable B cache')
    fixture('repair-state');warm(a,'PCP-PUBLIC-1-VERSION-2')
    wp('page-cache','disable');wait_bypass(a);check(True,'Per-site disable bypasses existing public cache')
    check(get(b)[1].get('x-page-cache')=='HIT','Per-site disable leaves B cache active')
    before=generations();fixture('change-disabled');after=generations();check(before[1]==after[1],'Disabled store coalesces bulk edits without generation churn')
    wp('page-cache','enable');warm(a,'PCP-PUBLIC-1-VERSION-3');check(True,'Per-site enable caches the latest disabled-store edits')
    wp('plugin','deactivate','page-cache-plugin','--network');wait_bypass(a);wait_bypass(b);check(True,'Plugin deactivation publishes disabled state without re-enabling at shutdown')
    wp('plugin','activate','page-cache-plugin','--network');warm(a,'PCP-PUBLIC-1-VERSION-3');check(True,'Network reactivation synchronizes cache state')
    (OUT/'http-results.json').write_text(json.dumps({'passed':len(CHECKS),'checks':CHECKS},indent=2))
finally:
    try:
        wp('plugin','activate','page-cache-plugin','--network')
        fixture('cleanup')
    finally:
        command(['docker','compose','up','-d','--wait','--wait-timeout','120','wordpress','nginx'],env=dict(os.environ,PAGE_CACHE_ENABLED='0'))
print(json.dumps({'passed':len(CHECKS),'cleaned':True,'global_cache_enabled':False}))
