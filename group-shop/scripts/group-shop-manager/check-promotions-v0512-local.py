#!/usr/bin/env python3
"""Real HTTP acceptance against the existing loopback QA fixture; no production URLs."""
import copy
import html
import http.cookiejar
import json
import re
import socket
from html.parser import HTMLParser
from pathlib import Path
from urllib.error import HTTPError
from urllib.parse import urlencode, urlsplit
from urllib.request import build_opener, ProxyHandler, HTTPCookieProcessor, HTTPRedirectHandler, Request

root = Path.cwd()
assert root == Path('/private/tmp/group-shop-manager-qa')
private = root / '.identity-private/promotions-v0512'
fixture_path = private / 'fixture.json'
fixture = json.loads(fixture_path.read_text())
hosts = {'www.main.local', 'www.branda.local', 'www.brandb.local'}
for host in hosts:
    assert socket.gethostbyname(host) == '127.0.0.1'

def allowed(url):
    p = urlsplit(url)
    assert p.scheme == 'http' and p.hostname in hosts and p.port in (None, 80), 'Only local QA targets'

class Redirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        allowed(newurl)
        return super().redirect_request(req, fp, code, msg, headers, newurl)

class Form(HTMLParser):
    def __init__(self, body):
        super().__init__()
        self.fields, self.select, self.options, self.option = {}, None, [], None
        self.feed(body)

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == 'input' and a.get('name') and 'disabled' not in a and a.get('type') not in ('submit', 'button'):
            if a.get('type') not in ('checkbox', 'radio') or 'checked' in a:
                self.fields[a['name']] = a.get('value', '')
        if tag == 'select' and a.get('name'):
            self.select, self.options = a['name'], []
        if tag == 'option' and self.select:
            self.options.append((a.get('value', ''), 'selected' in a))

    def handle_endtag(self, tag):
        if tag == 'select' and self.select:
            self.fields[self.select] = next((v for v, selected in self.options if selected), self.options[0][0])
            self.select = None

class Client:
    def __init__(self, base):
        self.base, self.nonce, self.logout = base, '', None
        self.jar = http.cookiejar.CookieJar()
        self.opener = build_opener(ProxyHandler({}), HTTPCookieProcessor(self.jar), Redirect())

    def request(self, path, data=None, api=False):
        url = path if path.startswith('http://') else self.base + path
        allowed(url)
        headers = {'Accept': 'application/json' if api else 'text/html'}
        if api:
            headers['Content-Type'] = 'application/json'
            if self.nonce:
                headers['Nonce'] = self.nonce
        payload = (json.dumps(data).encode() if api else urlencode(data, doseq=True).encode()) if data is not None else None
        try:
            response = self.opener.open(Request(url, data=payload, headers=headers), timeout=30)
        except HTTPError as error:
            response = error
        with response:
            body = response.read().decode()
            if response.headers.get('Nonce'):
                self.nonce = response.headers['Nonce']
            return response.code, json.loads(body) if api else body

    def login(self, login, password, path):
        self.request('/wp-login.php')
        status, body = self.request('/wp-login.php', {'log': login, 'pwd': password, 'testcookie': '1', 'redirect_to': self.base + path})
        match = re.search(r'href=[\'"]([^\'"]*wp-login\.php\?action=logout[^\'"]*)[\'"]', body)
        if match:
            self.logout = html.unescape(match[1])
        return status, body

    def cart(self, action='', data=None):
        return self.request('/wp-json/wc/store/v1/cart' + ('/' + action if action else ''), data, True)

checks = []
def check(condition, name):
    assert condition, name
    checks.append(name)

def fields(body):
    match = re.search(r'<form[^>]*class="gsm-promotions-form"[^>]*>(.*?)</form>', body, re.S)
    assert match, 'Missing promotion form'
    return Form(re.sub(r'<template\b.*?</template>', '', match[1], flags=re.S)).fields

def discount(cart):
    return int(cart['totals']['total_discount'])

main = Client('http://www.main.local')
staff = Client('http://www.main.local')
a = Client('http://www.branda.local')
b = Client('http://www.brandb.local')
path = '/wp-admin/admin.php?page=muti-storefront-plugin&tab=promotions&store=6'
original = None
try:
    status, body = main.login('gsm-admin', (root / '.qa-admin-password').read_text().strip(), path)
    check(status == 200 and '优惠设置' in body and 'v0.5.12' in body, 'Native authenticated six-tab promotion page')
    original = fields(body)
    check(original['free_min'] == '99.00' and original['tiers[0][percent]'] == '15.00', 'Store A form shows independent values')
    a.cart()
    a.cart('add-item', {'id':fixture['a'], 'quantity':1})
    status, body_b = main.request(path.replace('store=6', 'store=7'))
    check(status == 200 and fields(body_b)['tiers[0][percent]'] == '25.00', 'Store B form shows different values')
    # Exercise real POST, including atomic rejection and successful persistence, on test A only.
    changed = copy.deepcopy(original)
    changed['free_min'] = '101'
    status, saved = main.request('/wp-admin/admin-post.php', changed)
    check(status == 200 and '本店优惠设置已保存' in saved and fields(saved)['free_min'] == '101.00', 'Native POST persists store-specific threshold')
    current = fields(saved)
    bad = copy.deepcopy(current)
    bad['tiers[1][minimum]'] = bad['tiers[0][minimum]']
    status, rejected = main.request('/wp-admin/admin-post.php', bad)
    check(status == 200 and '门槛不能重复' in rejected, 'Duplicate threshold produces actionable form error')
    _, fresh = main.request(path)
    check(fields(fresh)['tiers[1][minimum]'] == '199.00', 'Rejected POST does not partially save policy')
    bad = copy.deepcopy(fields(fresh))
    bad['_wpnonce'] = 'invalid'
    status, _ = main.request('/wp-admin/admin-post.php', bad)
    check(status == 403, 'Invalid admin nonce rejected')
    bad = copy.deepcopy(fields(fresh))
    bad.pop('gsm_promotions_complete')
    status, rejected = main.request('/wp-admin/admin-post.php', bad)
    check(status == 200 and '优惠表单不完整' in rejected, 'Truncated admin form rejected')
    _, fresh = main.request(path)
    restore = fields(fresh)
    restore['free_min'] = original['free_min']
    status, restored = main.request('/wp-admin/admin-post.php', restore)
    check(status == 200 and fields(restored)['free_min'] == original['free_min'], 'HTTP test restores synthetic policy values')
    fixture['expected_policies']['6']['revision'] = fields(restored)['revision']
    fixture_path.write_text(json.dumps(fixture))
    fixture_path.chmod(0o600)
    original = None
    status, existing = a.request(fixture['urls']['6']['cart'])
    check(status == 200 and 'Store savings (15% OFF)' in existing and 'it seems the coupon' not in existing, 'Existing cart refreshes a changed rule without stale-code error')
    _, seeded = a.cart()
    for item in seeded['items']:
        a.cart('remove-item', {'key':item['key']})

    status, _ = staff.login(fixture['staff']['login'], fixture['staff']['password'], path)
    check(status == 403, 'Brand administrator cannot open central promotion settings')
    status, _ = staff.request('/wp-admin/admin-post.php', {'action':'gsm_promotions_save', 'store':'6'})
    check(status == 403, 'Brand administrator cannot POST promotion settings')
    anon = Client('http://www.main.local')
    status, body = anon.request(path)
    check('gsm-promotions-form' not in body, 'Anonymous user cannot read promotion form')

    for client, brand, product, expected in [(a, 6, fixture['a'], 1500), (b, 7, fixture['b'], 2500)]:
        status, cart = client.cart()
        check(status == 200 and 'gsm-promotions' in cart.get('extensions', {}), 'Store API extension registered for brand ' + str(brand))
        status, cart = client.cart('add-item', {'id':product, 'quantity':1})
        check(status in (200,201) and discount(cart) == expected, 'Real Store API automatic discount for brand ' + str(brand))
        check(any('Store savings' in text for text in cart['extensions']['gsm-promotions']['messages']), 'Store API exposes current savings message for brand ' + str(brand))
    code_a = a.cart()[1]['coupons'][0]['code']
    status, _ = b.cart('apply-coupon', {'code':code_a})
    check(status >= 400, 'Cross-store automatic code rejected over HTTP')
    status, _ = a.cart('apply-coupon', {'code':fixture['coupon_b']})
    check(status >= 400, 'Cross-store ordinary coupon rejected over HTTP')
    cart = a.cart()[1]
    key = cart['items'][0]['key']
    status, cart = a.cart('update-item', {'key':key, 'quantity':2})
    check(status == 200 and discount(cart) == 3600 and len(cart['coupons']) == 1, 'Store API quantity increase selects only highest tier')
    status, cart = a.cart('update-item', {'key':key, 'quantity':1})
    check(status == 200 and discount(cart) == 1500, 'Store API quantity decrease restores lower tier')
    status, cart = a.cart('apply-coupon', {'code':fixture['coupon_a']})
    check(status == 200 and discount(cart) == 1000 and len(cart['coupons']) == 1, 'Store API manual coupon replaces automatic discount')
    status, cart = a.cart('remove-coupon', {'code':fixture['coupon_a']})
    check(status == 200 and discount(cart) == 1500, 'Store API removal restores automatic tier discount')

    status, product = a.request(fixture['urls']['6']['product'])
    check(status == 200 and 'gsm-promotion-banner' in product and '15% OFF' in product and '18% OFF' in product and '20% OFF' in product, 'Product banner renders all current A tiers')
    status, product_b = b.request(fixture['urls']['7']['product'])
    check(status == 200 and '25% OFF' in product_b and '18% OFF' not in product_b, 'Product B banner uses its own rules')
    status, cart_html = a.request(fixture['urls']['6']['cart'])
    check(status == 200 and 'Store savings (15% OFF)' in cart_html and 'gsm-promotion-status' in cart_html, 'Classic cart renders native discount and progress')
    check('gsm-promotion-mini-total' in cart_html, 'Mini-cart contains after-discount total')
    status, checkout_html = a.request(fixture['urls']['6']['checkout'])
    check(status == 200 and 'gsm-promotion-checkout' in checkout_html, 'Classic checkout displays consistent savings status')
    status, block_html = a.request(fixture['urls']['6']['blocks'])
    check(status == 200 and 'wp-block-woocommerce-cart' in block_html and 'promotions.js' in block_html, 'Block cart loads promotion integration assets')
    _, body = main.request('/wp-admin/admin.php?page=muti-storefront-plugin&tab=promotions&store=1')
    check('name="enabled" value="1" checked' not in body, 'Main store promotion remains disabled')
    # Leave HTTP carts empty; only the explicitly created guest sessions are affected.
    for client in (a, b):
        _, cart = client.cart()
        for item in cart['items']:
            status, _ = client.cart('remove-item', {'key':item['key']})
            check(status == 200, 'Synthetic guest cart item removed')
finally:
    if original is not None:
        # Never silently restore over unknown concurrent changes after a failed probe.
        (private / 'http-needs-review').write_text('Inspect the synthetic A policy before cleanup.\n')
    for client in (main, staff):
        if client.logout:
            client.request(client.logout)

report = {'passed':len(checks), 'checks':checks, 'targets':'loopback .local only'}
(private / 'http.json').write_text(json.dumps(report, ensure_ascii=False, indent=2))
print(json.dumps(report, ensure_ascii=False, indent=2))
