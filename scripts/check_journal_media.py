#!/usr/bin/env python3
"""Require every archived Journal cover to reference a real packaged local image."""
from pathlib import Path
from html.parser import HTMLParser
from urllib.parse import urlsplit,unquote
import hashlib,json,sys

ROOT=Path(__file__).resolve().parents[1]
DIST=ROOT/'preview-dist'
manifest_path=ROOT/'public/media/journal/manifest.json'
manifest=json.loads(manifest_path.read_text()) if manifest_path.exists() else {}
articles=json.loads((ROOT/'database/data/blog-archive.json').read_text())
if '--require-manifest' in sys.argv:assert set(manifest)=={p['slug'] for p in articles},'Incomplete cover manifest'
class Covers(HTMLParser):
    def __init__(self):super().__init__();self.images=[]
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='img' and 'data-journal-image' in a:self.images.append(a)
def check(page,expected):
    parser=Covers();parser.feed(page.read_text())
    assert len(parser.images)==expected,(page,len(parser.images),expected)
    for img in parser.images:
        for name in ('src','data-image-fallback'):
            url=urlsplit(img[name]);assert not url.netloc and not url.scheme and url.path.startswith('/theluxurylook/media/'),(page,img)
            rel=unquote(url.path.removeprefix('/theluxurylook/'))
            path=DIST/rel;assert path.is_file() and path.stat().st_size>1000,(page,rel)
            assert (ROOT/'public'/rel).read_bytes()==path.read_bytes(),(page,rel)
        assert img.get('alt'),page
check(DIST/'blog/index.html',len(articles)+1)
for p in articles:
    row=manifest.get(p['slug'])
    if row and row['status']!='fallback':
        file=ROOT/'public'/row['path']
        assert file.read_bytes()[:4]==b'RIFF' and file.read_bytes()[8:12]==b'WEBP',file
        assert hashlib.sha256(file.read_bytes()).hexdigest()==row['sha256'],file
        assert max(row['width'],row['height'])<=1600
    check(DIST/'blog'/p['slug']/'index.html',1)
print(f'PASS: {len(articles)} Journal card images, index hero and {len(articles)} article heroes reference packaged, non-empty local media with a local fallback.')
