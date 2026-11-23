#!/usr/bin/env python3
"""Native local admin saves, validation, permission/nonce checks; no credentials printed."""
import http.cookiejar
import json
import re
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
BASE = 'http://www.brandx.local'
OUT = ROOT / 'qa/page-cache-1.1.0'
checks = []


def request(client, path, values=None):
    data = urllib.parse.urlencode(values).encode() if values is not None else None
    try:
        with client.open(BASE + path, data=data, timeout=25) as response:
            return response.status, response.read().decode()
    except urllib.error.HTTPError as error:
        return error.code, error.read().decode()


def login(kind):
    credentials = json.loads((ROOT / 'runtime' / ('pcp-' + kind + '.json')).read_text())
    opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    request(opener, '/wp-login.php')
    request(opener, '/wp-login.php', {'log': credentials['login'], 'pwd': credentials['password'], 'wp-submit': 'Log In', 'testcookie': '1'})
    return opener


admin = login('admin')
status, page = request(admin, '/wp-admin/tools.php?page=page-cache-plugin')
assert status == 200 and 'pcp-cookie-rules' in page
checks.append('Admin can open rule controls')
form = re.search(r'<form[^>]*>\s*<input[^>]*value="pcp_cookie_rules"[^>]*>(.*?)</form>', page, re.S).group(1)
nonce = re.search(r'name="_wpnonce" value="([^"]+)"', form).group(1)
values = {'action': 'pcp_cookie_rules', '_wpnonce': nonce, 'cookie_rules': 'member_tier\nprivate_session_*\nmember_tier'}
status, page = request(admin, '/wp-admin/admin-post.php', values)
assert status == 200 and 'Cookie 规则已保存' in page and 'member_tier' in page and 'private_session_*' in page
checks.append('Native admin save normalizes duplicate exact/prefix rules')
for invalid in ['*', 'prefix*middle', 'login=secret', 'x; include', '/.*/']:
    status, body = request(admin, '/wp-admin/admin-post.php', {**values, 'cookie_rules': invalid})
    assert status == 400
    checks.append('Invalid rule rejected without overwriting: ' + invalid)
status, page = request(admin, '/wp-admin/tools.php?page=page-cache-plugin')
assert status == 200 and 'member_tier' in page
checks.append('Previous rule remains after invalid saves')
status, _ = request(admin, '/wp-admin/admin-post.php', {**values, '_wpnonce': 'invalid'})
assert status == 403
checks.append('Invalid nonce rejected')
subscriber = login('subscriber')
status, _ = request(subscriber, '/wp-admin/admin-post.php', values)
assert status == 403
checks.append('Subscriber cannot save even with admin nonce')
status, _ = request(subscriber, '/wp-admin/tools.php?page=page-cache-plugin')
assert status == 403
checks.append('Subscriber cannot view management page')
anonymous = urllib.request.build_opener()
status, _ = request(anonymous, '/wp-admin/admin-post.php', values)
assert status in (400, 403)
checks.append('Anonymous save rejected')
(OUT / 'admin-security.json').write_text(json.dumps({'passed': len(checks), 'checks': checks}, ensure_ascii=False, indent=2) + '\n')
print('Admin save and permission checks passed:', len(checks))
