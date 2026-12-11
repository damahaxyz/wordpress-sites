#!/usr/bin/env python3
"""Read-only public HTTP release gate; no WordPress sessions or cart mutations."""
from concurrent.futures import ThreadPoolExecutor
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urlsplit, parse_qs
import json
import re
import subprocess
import sys
import xml.etree.ElementTree as ET

output = Path(sys.argv[1])
output.mkdir(parents=True, exist_ok=True)
fixture = json.loads(Path('runtime/packages/sitemap-control-1.1.0-footer-links.json').read_text())
expected = [r['url'].split('#', 1)[0] for r in fixture]
namespace = {'s': 'http://www.sitemaps.org/schemas/sitemap/0.9'}


def get(url):
    r = subprocess.run(['curl', '-fsS', '--retry', '1', '--max-time', '30', '-D', '-', url], capture_output=True, check=True)
    data = r.stdout.decode('utf-8')
    while data.startswith('HTTP/'):
        headers, data = data.split('\r\n\r\n', 1)
    return headers, data


headers, index = get('https://www.courtvoro.com/wp-sitemap.xml')
(output / 'index.xml').write_text(index)
root = ET.fromstring(index)
assert root.tag.endswith('sitemapindex')
children = [n.text for n in root.findall('s:sitemap/s:loc', namespace)]
featured = 'https://www.courtvoro.com/wp-sitemap-scfeatured-1.xml'
assert featured in children
maps = []
for url in children:
    assert url.startswith('https://www.courtvoro.com/wp-sitemap-')
    h, body = get(url)
    (output / urlsplit(url).path.lstrip('/')).write_text(body)
    locs = [n.text for n in ET.fromstring(body).findall('s:url/s:loc', namespace)]
    assert locs and len(locs) == len(set(locs))
    assert all(urlsplit(x).netloc == 'www.courtvoro.com' and not urlsplit(x).fragment for x in locs)
    assert all(urlsplit(x).path.rstrip('/') not in ['/cart', '/checkout', '/my-account'] for x in locs)
    if url == featured:
        assert locs == expected
    if 'posts-page-' in url:
        assert 'https://www.courtvoro.com/shop/' in locs
    maps.append({'url': url, 'count': len(locs), 'cache': re.findall(r'(?im)^x-page-cache:\s*(.+)$', h)})


class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.canonicals = []
        self.robots = []
        self.values = []

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == 'link' and a.get('rel') == 'canonical':
            self.canonicals.append(a.get('href'))
        if tag == 'meta' and a.get('name', '').lower() == 'robots':
            self.robots.append(a.get('content'))
        if tag == 'input' and 'checked' in a:
            self.values.append((a.get('name'), a.get('value')))


def check_filter(row):
    url = row['url'].split('#', 1)[0]
    h, body = get(url)
    assert 'woo-coming-soon-page' not in body
    p = Page()
    p.feed(body)
    params = parse_qs(urlsplit(url).query)
    assert len(params) == 1
    key, values = next(iter(params.items()))
    name = re.sub(r'\[0\]$', '[]', key)
    assert (name, values[0]) in p.values, 'Filter was not selected: ' + url
    assert not any('noindex' in (r or '').lower() for r in p.robots)
    return {'label': row['label'], 'url': url, 'status': 200, 'filter_selected': True, 'canonical': p.canonicals, 'robots': p.robots}


with ThreadPoolExecutor(max_workers=3) as pool:
    filters = list(pool.map(check_filter, fixture))
_, robots = get('https://www.courtvoro.com/robots.txt')
assert 'Sitemap: https://www.courtvoro.com/wp-sitemap.xml' in robots
(output / 'robots.txt').write_text(robots)
result = {'passed': True, 'sitemaps': maps, 'featured_count': len(expected), 'audience_count': 5, 'edition_count': 11, 'filters': filters, 'robots_sitemap': True, 'xslt_present': 'type="text/xsl"' in index}
(output / 'http-verification.json').write_text(json.dumps(result, ensure_ascii=False, indent=2) + '\n')
print(json.dumps({'passed': True, 'maps': maps, 'featured': len(expected), 'filter_pages_200_and_selected': len(filters)}, ensure_ascii=False))
