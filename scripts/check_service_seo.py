#!/usr/bin/env python3
"""Check the six editorial service destinations in the generated design-review site."""
from html.parser import HTMLParser
from pathlib import Path
import json
import re
import subprocess
import sys
from urllib.parse import urlsplit, unquote

ROOT=Path(__file__).resolve().parents[1]
published='--published' in sys.argv
site=ROOT if published else ROOT/'preview-dist'
rows=json.loads((ROOT/'database/data/services-seed.json').read_text(encoding='utf-8'))
class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.h1=0;self.title=False;self.titles=[];self.meta={};self.links=[];self.canonical=None;self.ids=set()
    def handle_starttag(self,tag,attrs):
        attrs=dict(attrs)
        if tag=='h1':self.h1+=1
        if tag=='title':self.title=True
        if tag=='meta' and 'name' in attrs:self.meta[attrs['name']]=attrs.get('content','')
        if tag=='link' and attrs.get('rel')=='canonical':self.canonical=attrs.get('href')
        if tag=='a':self.links.append(attrs.get('href',''))
        if 'id' in attrs:self.ids.add(attrs['id'])
    def handle_endtag(self,tag):
        if tag=='title':self.title=False
    def handle_data(self,data):
        if self.title:self.titles.append(data)

titles=set();descriptions=set()
assert len(rows)==6
for s in rows:
    slug=s['slug'];path=site/'services'/slug/'index.html'
    raw=path.read_text(encoding='utf-8')
    p=Page();p.feed(raw)
    assert p.h1==1,slug
    assert ''.join(p.titles)==s['meta_title'],slug
    assert p.meta['description']==s['meta_description'],slug
    assert 25<=len(s['meta_title'])<=72 and 80<=len(s['meta_description'])<=165,slug
    assert s['meta_title'] not in titles and s['meta_description'] not in descriptions,slug
    titles.add(s['meta_title']);descriptions.add(s['meta_description'])
    assert p.canonical=='https://www.theluxurylook.com/services/'+slug,slug
    assert 'noindex' in p.meta['robots'],slug
    assert 'service-details' in p.ids and 'service-faq' in p.ids,slug
    assert any(h.rstrip('/').endswith('/contact') for h in p.links),slug
    assert len(re.findall(r'^### ',s['body'],flags=re.M))>=6,slug
    assert len(s['body'].split())>=260,slug
    assert '"@type": "Service"' in raw,slug
    assert 'tll-service-block' in raw,slug
    for href in set(p.links):
        link=urlsplit(href)
        if href.startswith('#') and link.fragment:
            assert unquote(link.fragment) in p.ids,(slug,href,'missing section')
        if link.scheme or link.netloc or not link.path.startswith('/theluxurylook/'):
            continue
        rel=unquote(link.path.removeprefix('/theluxurylook/')).strip('/')
        target=site/rel/'index.html'
        assert target.is_file(),(slug,href,'missing internal link destination')
        if published:
            assert subprocess.run(['git','ls-files','--error-unmatch',str(target.relative_to(ROOT))],cwd=ROOT,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL).returncode==0,(slug,href,'destination not staged/tracked for deployment')
print('PASS: six unique service pages, metadata, canonicals, headings, inquiry links, Service schema, internal link targets and review-site indexing protection.')
