#!/usr/bin/env python3
"""Local-only endpoint security checks; uses disposable fixture credentials in memory."""
import http.cookiejar
import json
import re
import sys
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
BASE = 'http://www.brandx.local'

def request(client, path, values=None):
    data = urllib.parse.urlencode(values).encode() if values is not None else None
    try:
        with client.open(BASE + path, data=data, timeout=25) as response:
            return response.status, response.read().decode()
    except urllib.error.HTTPError as error:
        return error.code, error.read().decode()

def client(filename):
    credentials = json.loads((ROOT / 'runtime' / filename).read_text())
    opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    request(opener, '/wp-login.php')
    request(opener, '/wp-login.php', {'log': credentials['login'], 'pwd': credentials['password'], 'wp-submit': 'Log In', 'testcookie': '1'})
    return opener

admin = client('sitemap-control-qa-login.json')
status, html = request(admin, '/wp-admin/options-general.php?page=sitemap-control')
assert status == 200 and 'sc-manual-ids' in html
config = json.loads(re.search(r'var sitemapControl = (\{[^\n]*\});', html).group(1))
query = urllib.parse.urlencode({'action': 'sitemap_control_search', 'nonce': config['nonce'], 'q': 'Sitemap QA manual-page'})
status, body = request(admin, '/wp-admin/admin-ajax.php?' + query)
assert status == 200 and json.loads(body)['success'] and json.loads(body)['data']
checks = {'admin_search': status}
status, body = request(admin, '/wp-admin/admin-ajax.php?' + query.replace(config['nonce'], 'invalid'))
assert status == 403 and 'Sitemap QA' not in body
checks['invalid_search_nonce'] = status
status, body = request(admin, '/wp-admin/options.php', {'option_page': 'sitemap_control', 'action': 'update', '_wpnonce': 'invalid', 'sitemap_control_settings[enabled]': '0'})
assert status == 403
checks['invalid_settings_nonce'] = status
anonymous = urllib.request.build_opener()
status, body = request(anonymous, '/wp-admin/admin-ajax.php?' + query)
assert status in (400, 403) and 'Sitemap QA' not in body
checks['anonymous_search'] = status
subscriber = client('sitemap-control-qa-subscriber.json')
status, body = request(subscriber, '/wp-admin/admin-ajax.php?' + query)
assert status == 403 and 'Sitemap QA' not in body
checks['low_privilege_search'] = status
status, body = request(subscriber, '/wp-admin/options-general.php?page=sitemap-control')
assert status == 403 and 'sc-manual-ids' not in body
checks['low_privilege_settings_page'] = status
((Path(sys.argv[1]) if len(sys.argv) > 1 else ROOT / 'qa/sitemap-control-1.0.0') / 'security.json').write_text(json.dumps({'passed': True, 'checks': checks}, indent=2) + '\n')
print('Six native endpoint capability/nonce checks passed.')
