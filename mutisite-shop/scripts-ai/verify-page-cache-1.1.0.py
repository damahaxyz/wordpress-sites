#!/usr/bin/env python3
"""Public read-only tests of the private-cookie bypass strategy."""
from pathlib import Path
import hashlib
import json
import subprocess
import sys

out = Path(sys.argv[1])
state = json.loads((out / 'before.json').read_text())
tracking = '_ga=GA1.1.123.456; _ga_EDJE67JRVV=GS2.1.s123$o1$g1; sbjs_current=qa; _fbp=qa; unlisted=qa'
checks = []


def get(url, cookie=None):
    args = ['curl', '-sS', '--retry', '1', '--max-time', '30', '-D', '-', url]
    if cookie:
        args += ['-H', 'Cookie: ' + cookie]
    data = subprocess.check_output(args).decode('utf-8')
    while data.startswith('HTTP/'):
        head, data = data.split('\r\n\r\n', 1)
    headers = {k.lower(): v.strip() for line in head.splitlines() if ':' in line for k, v in [line.split(':', 1)]}
    return headers, data


for url in state['samples']:
    first, body = get(url, tracking)
    assert first.get('x-page-cache') in ['MISS', 'HIT', 'EXPIRED'], (url, first.get('x-page-cache'))
    second, cached = get(url, tracking.replace('123.456', '789.012'))
    assert second.get('x-page-cache') == 'HIT'
    assert hashlib.sha256(body.encode()).digest() == hashlib.sha256(cached.encode()).digest()
    assert 'sourcebuster' in cached and 'wc-order-attribution' in cached and 'G-EDJE67JRVV' in cached
    anonymous, _ = get(url)
    assert anonymous.get('x-page-cache') == 'HIT'
    checks.append({'url': url, 'public_first': first['x-page-cache'], 'public_second': second['x-page-cache'], 'anonymous': anonymous['x-page-cache'], 'version': second.get('x-page-cache-version'), 'analytics_scripts_retained': True})

for name in ['wordpress_logged_in_qa', 'wordpress_sec_qa', 'wp_woocommerce_session_qa', 'woocommerce_items_in_cart', 'woocommerce_cart_hash', 'wp-postpass_qa', 'comment_author_email_qa', 'PHPSESSID', 'woocommerce_recently_viewed', 'store_noticeqa', 'pll_language', 'wp-wpml_current_language', 'client_currency', 'aelia_cs_selected_currency', 'aelia_tax_exempt']:
    h, _ = get(state['samples'][0], tracking + '; ' + name + '=qa')
    assert h.get('x-page-cache') == 'BYPASS', name
    checks.append({'private_cookie_name': name, 'cache': 'BYPASS'})

for path in ['/cart/', '/checkout/', '/my-account/', '/wp-json/', '/wp-sitemap.xml', '/?cv_filter%5Baudience%5D%5B0%5D=kids']:
    h, _ = get('https://www.courtvoro.com' + path, tracking)
    assert h.get('x-page-cache') == 'BYPASS', path
    checks.append({'private_or_query_path': path, 'cache': 'BYPASS'})
for site in state['sites']:
    if site['id'] != 1:
        h, _ = get(site['url'] + '/', tracking)
        assert h.get('x-page-cache') != 'HIT'
        checks.append({'site_id': site['id'], 'cache': h.get('x-page-cache'), 'coming_soon': site['options']['woocommerce_coming_soon']})
(out / 'http-verification.json').write_text(json.dumps({'passed': len(checks), 'checks': checks}, ensure_ascii=False, indent=2) + '\n')
print(json.dumps({'passed': len(checks), 'public_pages_hit_with_ga_and_unknown_cookies': len(state['samples']), 'private_cookies_bypass': True}))
