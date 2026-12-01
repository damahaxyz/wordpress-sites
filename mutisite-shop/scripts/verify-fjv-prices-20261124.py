#!/usr/bin/env python3
"""Check three public variable products, their native variation JSON and cached HTML."""
import html
import json
import re
import subprocess
from decimal import Decimal
from pathlib import Path

root = Path(__file__).resolve().parents[1] / 'qa/fjv-price-update'
before = json.loads((root / 'before.json').read_text())
plan = json.loads((root / 'plan.json').read_text())
results = []
for old in ['21.98', '26.00', '39.89']:
    item = next(i for i in plan['items'] if i['old_price'] == old)
    url = before['parents'][str(item['parent_id'])]['url']
    checks = []
    for attempt in range(2):
        body = subprocess.check_output(['curl', '-fsS', '--retry', '1', '--max-time', '45', '-D', '-', '-A', 'CourtVoro-price-verification/1.0', url]).decode()
        while body.startswith('HTTP/'):
            head, body = body.split('\r\n\r\n', 1)
        assert head.splitlines()[0].split()[1] == '200'
        headers = {k: v.strip() for line in head.splitlines() if ':' in line for k, v in [line.split(':', 1)]}
        match = re.search(r'data-product_variations=([\'\"])(.*?)\1', body, re.S)
        assert match, f'Missing native variation data: {url}'
        variations = json.loads(html.unescape(match.group(2)))
        assert len(variations) == 5, url
        for variation in variations:
            assert Decimal(str(variation['display_regular_price'])) == Decimal(item['new_regular']), variation['variation_id']
            assert Decimal(str(variation['display_price'])) == Decimal(item['new_sale']), variation['variation_id']
        assert '<del' in body and '<ins' in body, f'Missing sale presentation: {url}'
        normalized = {k.lower(): v for k, v in headers.items()}
        checks.append({'status': 200, 'page_cache': normalized.get('x-page-cache'), 'version': normalized.get('x-page-cache-version'), 'variations': len(variations)})
    assert checks[-1]['page_cache'] == 'HIT', checks
    results.append({'url': url, 'old_price': old, 'regular': item['new_regular'], 'sale': item['new_sale'], 'requests': checks})
    print(f"PASS {item['sku']}: {item['new_regular']} / {item['new_sale']}; public variation prices, sale markup and HIT")
(root / 'public-verification.json').write_text(json.dumps({'passed': True, 'samples': results}, indent=2))
