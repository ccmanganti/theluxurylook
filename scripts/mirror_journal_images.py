#!/usr/bin/env python3
"""Archive existing studio Journal covers locally. Preserve source URLs and provenance.
Run on initial publication or explicitly with --refresh to retry missing originals.
"""
from concurrent.futures import ThreadPoolExecutor
from html.parser import HTMLParser
from io import BytesIO
from pathlib import Path
from urllib.parse import urlsplit, urlunsplit, urljoin
from urllib.request import Request, urlopen
import hashlib
import json
import re
import sys
from PIL import Image, ImageOps

ROOT=Path(__file__).resolve().parents[1]
OUT=ROOT/'public/media/journal'
MANIFEST=OUT/'manifest.json'
FALLBACK='media/atelier-motion-poster.jpg'
MAX_BYTES=24*1024*1024
CDN_HOSTS={'cdn.prod.website-files.com','uploads-ssl.webflow.com','assets.website-files.com','cdn.prod.website-files.com'}
UA='Mozilla/5.0 (compatible; TheLuxuryLookMigration/1.0)'
Image.MAX_IMAGE_PIXELS=60_000_000

def allowed(url):
    parts=urlsplit(url)
    return parts.scheme=='https' and parts.hostname in CDN_HOSTS

def read(url,maximum):
    req=Request(url,headers={'User-Agent':UA,'Accept':'image/avif,image/webp,image/*,*/*;q=0.8','Referer':'https://www.theluxurylook.com/'})
    with urlopen(req,timeout=9) as response:
        data=response.read(maximum+1)
    if len(data)>maximum:raise ValueError('download too large')
    return data

class Metadata(HTMLParser):
    def __init__(self):
        super().__init__();self.images=[]
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='meta' and a.get('property',a.get('name','')).lower() in ('og:image','og:image:secure_url','twitter:image'):
            self.images.append(a.get('content',''))

def optimize(url):
    with Image.open(BytesIO(read(url,MAX_BYTES))) as original:
        image=ImageOps.exif_transpose(original)
        if min(image.size)<150:raise ValueError('source is too small to be a cover')
        image.thumbnail((1600,1600),Image.Resampling.LANCZOS)
        if image.mode in ('RGBA','LA') or 'transparency' in image.info:
            rgba=image.convert('RGBA');background=Image.new('RGBA',rgba.size,(244,240,231,255));background.alpha_composite(rgba);image=background.convert('RGB')
        else:image=image.convert('RGB')
        buf=BytesIO();image.save(buf,format='WEBP',quality=83,method=6)
        return buf.getvalue(),image.size

def candidates(source):
    if not allowed(source):return []
    parts=urlsplit(source)
    return list(dict.fromkeys([source]+[urlunsplit(parts._replace(netloc=host)) for host in ('uploads-ssl.webflow.com','assets.website-files.com') if host!=parts.netloc]))

def original_metadata(article):
    source=article.get('source_url','')
    if urlsplit(source).hostname not in ('www.theluxurylook.com','theluxurylook.com'):return []
    try:
        parser=Metadata();parser.feed(read(source,3*1024*1024).decode('utf-8','replace'))
        return [urljoin(source,x) for x in parser.images if allowed(urljoin(source,x))]
    except Exception:return []

def mirror(article,old,refresh):
    slug=article['slug'];original=article.get('cover_image') or ''
    assert re.fullmatch(r'[a-z0-9-]+',slug),slug
    cached=old.get(slug,{})
    path=ROOT/'public'/cached.get('path','__missing__')
    if cached.get('original_url')==original and not refresh:
        if cached.get('status') in ('original','recovered') and path.is_file() and hashlib.sha256(path.read_bytes()).hexdigest()==cached.get('sha256'):
            return slug,cached
        if cached.get('status')=='fallback':return slug,cached
    attempted=set();failures=[]
    def attempt(urls):
        for url in urls:
            if url in attempted or not allowed(url):continue
            attempted.add(url)
            try:
                data,size=optimize(url)
                digest=hashlib.sha256(data).hexdigest()
                # The filename itself is content-addressed for cache-safe updates.
                name=f'{slug}-{digest[:12]}.webp'
                (OUT/name).write_bytes(data)
                return {'original_url':original,'source_url':url,'path':'media/journal/'+name,'status':'original' if url==original else 'recovered','sha256':digest,'width':size[0],'height':size[1]}
            except Exception as e:
                failures.append(type(e).__name__+': '+str(e)[:120])
        return None
    row=attempt([original])
    if not row:row=attempt(original_metadata(article))
    if not row:row=attempt(candidates(original))
    if not row:
        row={'original_url':original,'source_url':None,'path':FALLBACK,'status':'fallback','reason':'; '.join(failures)[:500] or 'No source image'}
    return slug,row

def main():
    OUT.mkdir(parents=True,exist_ok=True)
    assert (ROOT/'public'/FALLBACK).is_file(),'Missing local editorial fallback'
    articles=json.loads((ROOT/'database/data/blog-archive.json').read_text())
    old=json.loads(MANIFEST.read_text()) if MANIFEST.exists() else {}
    with ThreadPoolExecutor(max_workers=6) as pool:
        result=dict(pool.map(lambda article:mirror(article,old,'--refresh' in sys.argv),articles))
    MANIFEST.write_text(json.dumps(result,indent=2,ensure_ascii=False,sort_keys=True)+'\n',encoding='utf-8')
    counts={status:sum(row['status']==status for row in result.values()) for status in ('original','recovered','fallback')}
    for slug,row in result.items():print(f"Journal image {row['status']}: {slug}"+(f" ({row.get('reason','')})" if row['status']=='fallback' else ''))
    print(f"JOURNAL MEDIA: {counts['original']} original, {counts['recovered']} recovered, {counts['fallback']} local illustrative fallbacks; {len(result)} covers resolved.")
if __name__=='__main__':main()
