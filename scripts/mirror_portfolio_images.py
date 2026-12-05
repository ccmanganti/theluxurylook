#!/usr/bin/env python3
"""Archive exact legacy portfolio cover/gallery URLs. Never substitute unrelated photography."""
from concurrent.futures import ThreadPoolExecutor
from io import BytesIO
from pathlib import Path
from urllib.parse import urlsplit
from urllib.request import Request, build_opener, HTTPRedirectHandler
from PIL import Image, ImageOps
import hashlib,json,sys

ROOT=Path(__file__).resolve().parents[1]
OUT=ROOT/'public/media/portfolio'
MANIFEST=OUT/'manifest.json'
HOSTS={'cdn.prod.website-files.com','uploads-ssl.webflow.com','assets.website-files.com'}
WIDTHS=(480,960,1600)
MAX_BYTES=32*1024*1024
Image.MAX_IMAGE_PIXELS=36_000_000

def allowed(url):
    p=urlsplit(url)
    return p.scheme=='https' and p.hostname in HOSTS and not p.username and not p.password and not p.port

class SafeRedirect(HTTPRedirectHandler):
    def redirect_request(self,req,fp,code,msg,headers,newurl):
        if not allowed(newurl):raise ValueError('Unexpected source host')
        return super().redirect_request(req,fp,code,msg,headers,newurl)

def mirror(source,old,refresh):
    cached=old.get(source,{})
    if not refresh and cached.get('status')=='original' and all((ROOT/'public'/p).is_file() for p in cached.get('variants',{}).values()) and len(cached.get('variants',{}))==3:
        return source,cached
    if not refresh and cached.get('status')=='unavailable':return source,cached
    try:
        req=Request(source,headers={'User-Agent':'Mozilla/5.0 (compatible; TheLuxuryLookMigration/1.0)','Accept':'image/*','Referer':'https://www.theluxurylook.com/'})
        with build_opener(SafeRedirect()).open(req,timeout=12) as response:
            data=response.read(MAX_BYTES+1)
        if len(data)>MAX_BYTES:raise ValueError('Original exceeds archival download guard')
        with Image.open(BytesIO(data)) as original:
            im=ImageOps.exif_transpose(original)
            if im.width*im.height>36_000_000:raise ValueError('Original exceeds safe decode size')
            if im.mode in ('RGBA','LA') or 'transparency' in im.info:
                rgba=im.convert('RGBA');bg=Image.new('RGBA',rgba.size,(244,240,232,255));bg.alpha_composite(rgba);im=bg.convert('RGB')
            else:im=im.convert('RGB')
            paths={};widths={};total=0
            for w in WIDTHS:
                copy=im.copy();copy.thumbnail((w,3200),Image.Resampling.LANCZOS)
                buf=BytesIO();copy.save(buf,format='WEBP',quality=82,method=4)
                encoded=buf.getvalue();digest=hashlib.sha256(encoded).hexdigest()[:24];name=f'{digest}-{w}.webp'
                (OUT/name).write_bytes(encoded);paths[str(w)]='media/portfolio/'+name;widths[str(w)]=copy.width;total+=len(encoded)
            return source,{'status':'original','variants':paths,'widths':widths,'original_bytes':len(data),'variant_bytes':total}
    except Exception as e:
        # Preserve source URLs and let the page try the original; no invented fallback image.
        return source,{'status':'unavailable','reason':str(e)[:160]}

def main():
    OUT.mkdir(parents=True,exist_ok=True)
    data=json.loads((ROOT/'database/data/portfolio-seed.json').read_text())
    urls=set()
    for p in data['projects']+data['categories']:
        for key in ('cover_image','preview_cover_image','hero_image','preview_hero_image'):
            if p.get(key):urls.add(p[key])
        for key in ('gallery','preview_gallery','before_gallery'):
            for photo in p.get(key) or []:
                if isinstance(photo,dict):urls.update(photo[k] for k in ('url','after_url') if photo.get(k))
    sources=sorted(u for u in urls if allowed(u))
    old=json.loads(MANIFEST.read_text()) if MANIFEST.is_file() else {}
    with ThreadPoolExecutor(max_workers=8) as pool:
        rows=dict(pool.map(lambda u:mirror(u,old,'--refresh' in sys.argv),sources))
    MANIFEST.write_text(json.dumps(rows,indent=2,sort_keys=True)+'\n')
    count=sum(v['status']=='original' for v in rows.values())
    print(f'PORTFOLIO MEDIA: {count}/{len(rows)} exact originals archived; {len(rows)-count} retain original URLs. Three responsive WebP sizes per archived image.')
    print('Archived source bytes:',sum(v.get('original_bytes',0) for v in rows.values()),'480px bytes:',sum((ROOT/'public'/v['variants']['480']).stat().st_size for v in rows.values() if v['status']=='original'))

if __name__=='__main__':main()
