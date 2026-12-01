#!/usr/bin/env python3
"""Validate shared SVG-free icon delivery, mobile controls and motion across all preview routes."""
from pathlib import Path
from html.parser import HTMLParser
import re

ROOT=Path(__file__).resolve().parents[1]
assets=ROOT/'public/assets'
font=assets/'fonts/bootstrap-icons.woff2'
assert font.read_bytes()[:4]==b'wOF2', 'Local Bootstrap icon font missing'
assert (assets/'fonts/bootstrap-icons-LICENSE.txt').is_file()
css=(assets/'interface.css').read_text()
js=(assets/'interface.js').read_text()
assert '@font-face' in css and 'fonts/bootstrap-icons.woff2' in css
assert 'prefers-reduced-motion' in css and 'prefers-reduced-motion' in js
assert not re.search(r'<svg\b|createElementNS\(',js,re.I)
assert 'max-width:760px' in css and 'min-height:44px' in css
assert '100dvh' in css and 'font-size:16px' in css
class Page(HTMLParser):
    def __init__(self):
        super().__init__();self.css=False;self.js=False;self.menu=False;self.inquiry=False;self.svg=0
    def handle_starttag(self,tag,attrs):
        a=dict(attrs);cl=a.get('class','').split()
        if tag=='link' and 'interface.css' in a.get('href',''):self.css=True
        if tag=='script' and 'interface.js' in a.get('src',''):self.js=True
        if tag=='button' and 'x-menu-toggle' in cl:self.menu=a.get('aria-controls')=='primary-nav'
        if tag=='a' and 'x-mobile-inquiry' in cl:self.inquiry=bool(a.get('href') and a.get('aria-label'))
        if tag=='svg':self.svg+=1
pages=sorted((ROOT/'preview-dist').rglob('*.html'))
assert len(pages)>100
for p in pages:
    page=Page();page.feed(p.read_text(encoding='utf-8'))
    assert page.css and page.js and page.menu and page.inquiry,p
    assert not page.svg,(p,'inline SVG found')
assert (ROOT/'preview-dist/assets/fonts/bootstrap-icons.woff2').is_file()
print(f'PASS: {len(pages)} generated pages load local icon and responsive interface assets; accessible menu, inquiry link, no inline SVG, reduced-motion safeguards.')
