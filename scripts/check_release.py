#!/usr/bin/env python3
"""Reject missing legacy routes, mismatched shared layouts and stale frontend URLs."""
from pathlib import Path
from html.parser import HTMLParser
from urllib.parse import urlsplit,parse_qs
import hashlib
import json
import re

ROOT=Path(__file__).resolve().parents[1]
DIST=ROOT/'preview-dist'
ASSETS=ROOT/'public/assets'
versions={p.name:hashlib.sha256(p.read_bytes()).hexdigest()[:16] for p in ASSETS.iterdir() if p.is_file() and p.suffix in ('.css','.js')}
release=hashlib.sha256('\n'.join(name+':'+versions[name] for name in sorted(versions)).encode()).hexdigest()[:16]
critical=(ASSETS/'navigation-critical.css').read_text()
class Shell(HTMLParser):
    def __init__(self):
        super().__init__()
        self.assets=[];self.headers=0;self.footers=0;self.main=0;self.menus=0;self.release=None;self.meta=None
    def handle_starttag(self,tag,attrs):
        a=dict(attrs);classes=a.get('class','').split()
        if tag=='body':self.release=a.get('data-interface-release')
        if tag=='meta' and a.get('name')=='tll-interface-release':self.meta=a.get('content')
        if tag=='header' and 'x-header' in classes:self.headers+=1
        if tag=='footer' and 'x-footer' in classes:self.footers+=1
        if tag=='main' and a.get('id')=='main':self.main+=1
        if tag=='nav' and a.get('id')=='primary-nav':self.menus+=1
        url=a.get('href') if tag=='link' and a.get('rel')=='stylesheet' else a.get('src') if tag=='script' else None
        if url and url.startswith('/theluxurylook/assets/'):
            self.assets.append(url)
pages=sorted(DIST.rglob('*.html'))
legacy=json.loads((ROOT/'database/data/legacy-sitemap.json').read_text())
for row in legacy:
    assert (DIST/row['path'].strip('/')/'index.html').is_file(),('missing original route',row['path'])
expected=None
for p in pages:
    raw=p.read_text(encoding='utf-8');shell=Shell();shell.feed(raw)
    assert (shell.headers,shell.footers,shell.main,shell.menus)==(1,1,1,1),(p,'inconsistent site shell')
    assert shell.release==release and shell.meta==release,(p,'different interface release')
    assert critical in raw and 'id="tll-critical-navigation"' in raw,(p,'missing navigation guard')
    assert 'noindex' in raw,(p,'preview indexing policy changed')
    if expected is None:expected=shell.assets
    assert shell.assets==expected,(p,'different stylesheet/script order')
    for url in shell.assets:
        parsed=urlsplit(url);name=parsed.path.rsplit('/',1)[-1]
        assert parse_qs(parsed.query).get('v')==[versions[name]],(p,'stale asset URL',url)
        assert (DIST/'assets'/name).read_bytes()==(ASSETS/name).read_bytes(),(p,'asset mismatch',name)
assert len(pages)>=125 and len(expected)>=17
print(f'PASS: {len(pages)} pages, {len(legacy)} legacy URLs, one shared header/footer and content-versioned asset order; interface release {release}.')
