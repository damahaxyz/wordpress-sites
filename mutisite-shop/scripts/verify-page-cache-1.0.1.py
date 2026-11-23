#!/usr/bin/env python3
"""Public read-only release checks with synthetic attribution/private cookies."""
from pathlib import Path
import hashlib
import json
import subprocess
import sys

out = Path(sys.argv[1])
state = json.loads((out / 'before.json').read_text())
names = ['sbjs_current', 'sbjs_current_add', 'sbjs_first', 'sbjs_first_add', 'sbjs_migrations', 'sbjs_session', 'sbjs_udata']
tracking = '; '.join(name + '=qa%3Dtypein%7C%7C%7Csrc%3Ddirect' for name in names)
checks = []


def get(url, cookie=None):
    args = ['curl', '-fsS', '--retry', '1', '--max-time', '30', '-D', '-', url]
    if cookie:
        args.extend(['-H', 'Cookie: ' + cookie])
    data = subprocess.check_output(args).decode('utf-8')
    while data.startswith('HTTP/'):
        head, data = data.split('\r\n\r\n', 1)
    headers = dict(line.split(':', 1) for line in head.splitlines() if ':' in line)
    return {k.lower(): v.strip() for k, v in headers.items()}, data


for url in state['samples']:
    first, body = get(url, tracking)
    assert first.get('x-page-cache') in ['MISS', 'HIT', 'EXPIRED'], (url, first)
    second, cached = get(url, tracking.replace('typein', 'organic'))
    assert second.get('x-page-cache') == 'HIT', (url, second)
    assert hashlib.sha256(body.encode()).digest() == hashlib.sha256(cached.encode()).digest()
    assert 'sourcebuster' in cached and 'wc-order-attribution' in cached
    anonymous, _ = get(url)
    assert anonymous.get('x-page-cache') == 'HIT'
    checks.append({'url': url, 'tracking_first': first['x-page-cache'], 'tracking_second': second['x-page-cache'], 'anonymous': anonymous['x-page-cache'], 'version': second.get('x-page-cache-version'), 'attribution_scripts_retained': True})

for private in ['wordpress_logged_in_test=1', 'wp_woocommerce_session_test=1', 'woocommerce_items_in_cart=1', 'woocommerce_cart_hash=qa', 'currency=EUR', '_ga=qa', 'unknown=qa', 'sbjs_future=qa']:
    h, _ = get(state['samples'][0], tracking + '; ' + private)
    assert h.get('x-page-cache') == 'BYPASS', private
    checks.append({'private_cookie_name': private.split('=')[0], 'status': 'BYPASS'})
for path in ['/cart/', '/my-account/', '/wp-json/', '/wp-sitemap.xml', '/?cv_filter%5Baudience%5D%5B0%5D=kids']:
    h, _ = get('https://www.courtvoro.com' + path, tracking)
    assert h.get('x-page-cache') == 'BYPASS', path
    checks.append({'private_or_query_path': path, 'status': 'BYPASS'})
for site in state['sites']:
    if site['id'] != 1:
        h, _ = get(site['url'] + '/', tracking)
        assert h.get('x-page-cache') != 'HIT', 'Coming soon site cached'
        checks.append({'site_id': site['id'], 'coming_soon': site['options']['woocommerce_coming_soon'], 'cache': h.get('x-page-cache')})
(out / 'http-verification.json').write_text(json.dumps({'passed': len(checks), 'checks': checks}, ensure_ascii=False, indent=2) + '\n')
print(json.dumps({'http_checks_passed': len(checks), 'public_tracking_requests_hit': len(state['samples']), 'unknown_private_cookies_bypass': True}))
