#!/usr/bin/env python3
"""Generate a complete, noindex visual review of the new Laravel design.

Uses the same project and offering seeds as Laravel. Never claims that temporary
photographs depict a particular named project. Never activates checkout/forms.
GitHub Pages remains a static review; Filament requires PHP hosting.
"""
from __future__ import annotations
from pathlib import Path
import founder_preview
import html, json, shutil, re, hashlib

ROOT=Path(__file__).resolve().parents[1]
DEST=ROOT/'preview-dist'
BASE='/theluxurylook/'
ASSET_ROOT=ROOT/'public/assets'
ASSET_VERSIONS={p.name:hashlib.sha256(p.read_bytes()).hexdigest()[:16] for p in sorted(ASSET_ROOT.iterdir()) if p.is_file() and p.suffix in ('.css','.js')}
INTERFACE_RELEASE=hashlib.sha256('\n'.join(name+':'+ASSET_VERSIONS[name] for name in sorted(ASSET_VERSIONS)).encode()).hexdigest()[:16]
CRITICAL_NAV=(ASSET_ROOT/'navigation-critical.css').read_text(encoding='utf-8')
def asset_url(name):return BASE+'assets/'+name+'?v='+ASSET_VERSIONS[name]
load=lambda filename:json.loads((ROOT/'database/data'/filename).read_text('utf-8'))
JOURNAL_MANIFEST=ROOT/'public/media/journal/manifest.json'
JOURNAL_MEDIA=json.loads(JOURNAL_MANIFEST.read_text(encoding='utf-8')) if JOURNAL_MANIFEST.is_file() else {}
JOURNAL_FALLBACK='media/atelier-motion-poster.jpg'
JOURNAL_ARCHIVE=load('blog-archive.json'); JOURNAL_BY_SLUG={x['slug']:x for x in JOURNAL_ARCHIVE}; LOCAL_META=load('local-seo-pages.json'); CURRENT_PATH='/'
PORT=load('portfolio-seed.json')
PROJECTS=PORT['projects'];CATEGORIES=PORT['categories'];SERVICES=load('services-seed.json')
OFFERINGS=load('experience-offerings.json');PAGES=load('pages-seed.json');LEGACY=load('legacy-sitemap.json');VIDEOS=load('studio-videos.json');FOUNDER=load('founder-profile.json')
CATS={c['slug']:c for c in CATEGORIES}
EDU=[o for o in OFFERINGS if o['kind']=='education'];DALLAS=[o for o in OFFERINGS if o['kind']=='dallas'];BUYING=[o for o in OFFERINGS if o['kind']=='buying-trip']
STOCK=[
'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1350&q=78',
'https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=1350&q=78',
'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1350&q=78',
'https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?auto=format&fit=crop&w=1350&q=78',
'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1350&q=78',
'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?auto=format&fit=crop&w=1350&q=78',
'https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1350&q=78',
'https://images.unsplash.com/photo-1600566753051-f0b89df2dd90?auto=format&fit=crop&w=1350&q=78'
]

def E(v):return html.escape(str(v or ''),quote=True)
def U(p=''):
    return BASE+(str(p).strip('/')+'/' if str(p).strip('/') else '')
def A(p,label,cls='x-underlink'):
    return f'<a class="{cls}" href="{U(p)}">{E(label)} ↗</a>'
def media(src,alt='',kind='landscape',priority=False):
    return (f'<div class="x-media x-media--{kind}"><img src="{E(src)}" alt="{E(alt)}" '
            f'width="1200" height="900" decoding="async" loading="{ "eager" if priority else "lazy" }"></div>')
PORTFOLIO_MANIFEST=ROOT/'public/media/portfolio/manifest.json'
PORTFOLIO_MEDIA=json.loads(PORTFOLIO_MANIFEST.read_text()) if PORTFOLIO_MANIFEST.is_file() else {}
def portfolio_photo(src,alt='',eager=False,preferred=960,sizes='(max-width:700px) 100vw, (max-width:1050px) 50vw, 33vw',width=960,height=720):
    from urllib.parse import urlsplit,parse_qsl,urlunsplit,urlencode
    original=src or ''
    variants={}
    row=PORTFOLIO_MEDIA.get(original,{})
    variants={int(w):BASE+v for w,v in row.get('variants',{}).items() if (ROOT/'public'/v).is_file()}
    if not variants and urlsplit(original).hostname=='images.unsplash.com':
        parts=urlsplit(original);params=dict(parse_qsl(parts.query))
        for k in ('h','crop','dpr'):params.pop(k,None)
        for w in (480,960,1600):variants[w]=urlunsplit(parts._replace(query=urlencode(dict(params,w=w,q=78,fit='max',auto='format'))))
    resolved=variants.get(preferred,next(iter(variants.values()),original))
    entries={}
    for w,v in sorted(variants.items()):
        actual=int(row.get('widths',{}).get(str(w),w))
        entries.setdefault(actual,v)
    source_set=', '.join(f'{v} {w}w' for w,v in sorted(entries.items()))
    responsive=f' srcset="{E(source_set)}" sizes="{E(sizes)}"' if source_set else ''
    priority=' fetchpriority="high"' if eager else ''
    return f'<img data-portfolio-image src="{E(resolved)}"{responsive} data-original-src="{E(original)}" alt="{E(alt)}" width="{width}" height="{height}" decoding="async" loading="{"eager" if eager else "lazy"}"{priority}>'
def photourl(p):return p.get('cover_image') or p.get('preview_cover_image') or STOCK[0]
def title(p):return p.get('preview_title') or p.get('title') or 'Portfolio Project'
def pill(p,label,light=False):return f'<a class="x-pill{" x-pill--light" if light else ""}" href="{U(p)}">{E(label)} <span>↗</span></a>'
def h2(s):return f'<h2>{s}</h2>'
def eyebrow(s):return f'<span class="x-eyebrow">{E(s)}</span>'
def actions(p,label):return pill(p,label)

def video_frame():
    """Three stationary stills, opacity fading only. NO MP4/YouTube autoplay or zoom."""
    poster=U('media/atelier-motion-poster.jpg').rstrip('/')
    one=STOCK[1];two=STOCK[3]
    return (f'<div class="x-ambient x-ambient--still-fade" data-ambient-container>'
            f'<img class="x-ambient-poster" src="{poster}" alt="" width="960" height="661">'
            f'<img class="x-ambient-fade x-ambient-fade--1" src="{E(one)}" alt="" width="1500" height="1000" loading="lazy">'
            f'<img class="x-ambient-fade x-ambient-fade--2" src="{E(two)}" alt="" width="1500" height="1000" loading="lazy">'
            f'<div class="x-ambient-tone" aria-hidden="true"></div></div>')

def film_button(video, extra='', label='Watch film'):
    """No iframe until visitor clicks; Vimeo hash is retained intact."""
    if not video:return ''
    heading=E(video['title']);source=E(video.get('video_url') or video.get('youtube_url'))
    return (f'<button type="button" class="x-film-cta {extra}" data-video-url="{source}" '
            f'data-video-title="{heading}" aria-label="Play {heading}">'
            f'<span class="x-play-icon">▶</span> {E(label)}</button>')

def film_feature():
    featured=next((v for v in sorted(VIDEOS,key=lambda x:x['sort_order']) if v['placement']=='home' and v['is_published']),None)
    if not featured:return ''
    poster=E(featured['poster_url']);heading=E(featured['title'])
    return (f'<section class="x-film-feature x-wrap" aria-label="Latest studio film">'
            f'<div class="x-film-feature__copy">{eyebrow("AN INSIDE LOOK / THE LUXURY LOOK")}<h2>See the vision<br><em>in motion.</em></h2>'
            '<p>Discover the vision, craftsmanship and perspective behind The Luxury Look through our featured studio film.</p>'
            f'<span class="x-film-provider">FEATURED FILM / THE LUXURY LOOK</span></div>'
            f'<div class="x-film-feature__visual"><img src="{poster}" loading="lazy" width="1280" height="720" alt="{heading} video poster">'
            f'{film_button(featured,label="Watch the latest film")}</div></section>')

def film_gallery():
    films=sorted((v for v in VIDEOS if v['placement']=='gallery' and v['is_published']),key=lambda v:v['sort_order'])
    if not films:return ''
    cards=[]
    for i,film in enumerate(films):
        cover=E(film['poster_url']);heading=E(film['title']);caption=E(film.get('caption',''))
        cards.append(f'<article class="x-film-library__card"><div class="x-film-library__image"><img src="{cover}" loading="lazy" decoding="async" width="960" height="540" alt="{heading} video cover">{film_button(film,label="Play film")}</div>'
                     f'<div class="x-film-library__meta"><span>FILM / {i+1:02d}</span><h3>{heading}</h3><p>{caption}</p></div></article>')
    return (f'<section class="x-film-library x-section" aria-label="More studio films"><div class="x-wrap"><header class="x-film-library__heading">'
            f'<div>{eyebrow("FROM THE FILM ARCHIVE")}<h2>The studio,<br><em>on film.</em></h2></div>'
            '<p>Step inside selected spaces and conversations with Kristine. Choose a film to watch.</p></header>'
            f'<div class="x-film-library__grid">{"".join(cards)}</div></div></section>')

def founder_spotlight():
    return founder_preview.spotlight(FOUNDER,U,E)

def founder_about():
    return founder_preview.about(FOUNDER,VIDEOS,U,E)

def buying_trips():
    cards=''.join('<article>'+eyebrow(E(o['audience']))+f'<h3>{E(o["title"])}</h3><p>{E(o["summary"])}</p>'+
                  A('buying-trips/'+o['slug'],'Discuss this approach')+'</article>' for o in BUYING)
    return (f'<section class="x-buying-hero x-wrap"><div>{eyebrow("THE LUXURY LOOK / BUYING TRIPS")}'
            '<h1>Travel with<br><em>a purpose.</em><br>Return with a point of view.</h1>'
            '<p>Design-led buying journeys, from Dallas Market to other sourcing experiences shaped around your project. Dallas is one destination within a wider Buying Trips offering.</p>'
            f'<div class="x-actions">{pill("contact","Discuss a Buying Trip")}<a class="x-underlink" href="#experiences">Explore the experiences ↓</a></div>'
            '<p class="x-preview-disclaimer">Destinations, dates, availability, market access and fees are confirmed individually.</p></div>'
            f'<div class="x-buying-hero__art">{video_frame()}</div></section>'
            f'<section class="x-section x-wrap" id="experiences"><div class="x-heading"><div>{eyebrow("01 / DESTINATION & DISCOVERY")}'
            '<h2>Buying with<br><em>intention.</em></h2></div><p>Choose where to begin.</p></div><div class="x-buying-paths">'
            f'<article class="x-buying-path"><img src="{E(STOCK[1])}" alt="Illustrative furniture sourcing" loading="lazy" width="1200" height="900">'
            f'{eyebrow("FEATURED MARKET / DALLAS")}<h2>Dallas Market<br><em>Experiences</em></h2>'
            f'<p>Dallas is one market destination in the broader buying trips collection.</p><a href="{U("buying-trips/dallas-market")}">Explore Dallas Market ↗</a></article>'
            f'<article class="x-buying-path"><img src="{E(STOCK[5])}" alt="Illustrative interior sourcing" loading="lazy" width="1200" height="900">'
            f'{eyebrow("BESPOKE / OTHER DESTINATIONS")}<h2>Beyond<br><em>the Market</em></h2>'
            f'<p>Ask the studio about other markets and possible design journeys shaped around your goals. Every experience is shaped around individual goals and an agreed scope.</p><a href="{U("contact")}">Discuss other destinations ↗</a></article>'
            f'</div></section><section class="x-section x-wrap"><div class="x-heading"><div>{eyebrow("02 / WAYS TO WORK TOGETHER")}'
            f'<h2>Choose your<br><em>approach.</em></h2></div></div><div class="x-buying-grid">{cards}</div></section>'
            +row_cta('Bring the brief.<br><em>Find the direction.</em>','The journey begins with what you want to source and the places you are considering.','Discuss Buying Trips'))

def seo_preview(path,title,description):
    """Distinctive page metadata; staging is always noindex."""
    normalized='/' + path.strip('/') if path.strip('/') else '/'
    canonical='https://www.theluxurylook.com'+normalized
    approved=LOCAL_META.get('routes',{}).get(normalized,{})
    title=approved.get('title') or title+' | The Luxury Look'
    description=approved.get('description') or description
    image=None
    market=None
    article=None
    if normalized.startswith('/blog/'):
        article=JOURNAL_BY_SLUG.get(normalized.rsplit('/',1)[-1])
        if article:
            title=article['title']+' | The Luxury Look Journal'
            description=article.get('excerpt','')
            image=article.get('cover_image')
    elif normalized.startswith('/portfolios/'):
        p=next((x for x in PROJECTS if normalized=='/portfolios/'+x['slug']),None)
        if p:
            title=(p.get('preview_title') or p['title'])+' | The Luxury Look Portfolio'
            description=p.get('summary') or 'Selected portfolio project from The Luxury Look.'
            image=photourl(p)
            market=p.get('location') or None
    elif normalized.startswith('/services/'):
        item=next((x for x in SERVICES if normalized=='/services/'+x['slug']),None)
        if item:
            title=(item.get('meta_title') or item['title']+' | The Luxury Look')
            description=item.get('meta_description') or item.get('summary') or description
            image=item.get('preview_cover_image') or item.get('cover_image')
            market='Scottsdale, Arizona'
    elif normalized.startswith('/portfolio/'):
        c=next((x for x in CATEGORIES if normalized=='/portfolio/'+x['slug']),None)
        if c:
            title=c.get('meta_title') or (c['title']+' | The Luxury Look Portfolio')
            description=c.get('meta_description') or c.get('description') or description
            image=c.get('hero_image')
    elif normalized in ['/', '/design','/home-staging','/builders-and-agents','/services','/contact','/about','/the-studio']:
        market='Scottsdale, Arizona'
    if len(description)<30:description='Explore carefully considered design, interiors and projects from The Luxury Look.'
    description=' '.join(description.split())[:165]
    title=' '.join(title.split())[:80]
    return {'path':normalized,'canonical':canonical,'title':title,'description':description,
            'image':image,'market':market,'article':article}

def seo_preview_head(meta):
    title=E(meta['title']);description=E(meta['description']);url=E(meta['canonical'])
    tags=f'<title>{title}</title><meta name="description" content="{description}"><link rel="canonical" href="{url}">'
    tags+=f'<meta property="og:site_name" content="The Luxury Look"><meta property="og:title" content="{title}"><meta property="og:description" content="{description}"><meta property="og:url" content="{url}">'
    tags+='<meta name="twitter:card" content="summary_large_image">'
    tags+=f'<meta name="twitter:title" content="{title}"><meta name="twitter:description" content="{description}">'
    if meta['image']:
        image=E(meta['image'])
        tags+=f'<meta property="og:image" content="{image}"><meta name="twitter:image" content="{image}">'
    if meta['market']:tags+=f'<meta name="geo.placename" content="{E(meta["market"])}"><meta name="geo.region" content="US-AZ">'
    root='https://www.theluxurylook.com/'
    business={'@type':'LocalBusiness','@id':root+'#studio','name':'The Luxury Look','url':root,
       'address':{'@type':'PostalAddress','streetAddress':'4343 N Scottsdale Rd Suite 150',
          'addressLocality':'Scottsdale','addressRegion':'AZ','postalCode':'85251','addressCountry':'US'}}
    crumbs=[{'@type':'ListItem','position':1,'name':'Home','item':root}]
    if meta['path']!='/':
        first=meta['path'].strip('/').split('/')[0]
        if '/' in meta['path'].strip('/') and first in ('blog','services','portfolios','portfolio','buying-trips'):
            parent='portfolio' if first=='portfolios' else first
            crumbs.append({'@type':'ListItem','position':2,'name':parent.replace('-',' ').title(),'item':root+parent})
        crumbs.append({'@type':'ListItem','position':len(crumbs)+1,'name':meta['title'].split(' | ')[0],'item':meta['canonical']})
    item={'@type':'BlogPosting' if meta['article'] else 'WebPage',
        '@id':meta['canonical']+'#page','url':meta['canonical'],
        'name':meta['title'],'description':meta['description'],
        'breadcrumb':{'@id':meta['canonical']+'#breadcrumbs'},'publisher':{'@id':root+'#studio'}}
    if meta['article']:
        item['headline']=meta['article']['title']
        if meta['article'].get('published_at'):item['datePublished']=meta['article']['published_at']
    if meta['market']:item['spatialCoverage']={'@type':'Place','name':meta['market']}
    data={'@context':'https://schema.org','@graph':[business,item,{'@type':'BreadcrumbList','@id':meta['canonical']+'#breadcrumbs','itemListElement':crumbs}]}
    if meta['path'].startswith('/services/'):
        service_item=next((s for s in SERVICES if meta['path']=='/services/'+s['slug']),None)
        if service_item:data['@graph'].append({'@type':'Service','name':service_item['title'],'description':meta['description'],'provider':{'@id':root+'#studio'},'url':meta['canonical']})
    data_json=json.dumps(data,ensure_ascii=False).replace('<','\\u003c')
    return tags+'<script type="application/ld+json">'+data_json+'</script>'

def shell(title_text,body,description='Luxury interior design, home staging and considered living in Scottsdale, Arizona.'):
    meta=seo_preview(CURRENT_PATH,title_text,description)
    seo_head=seo_preview_head(meta)
    nav=[('design','Design'),('portfolio','Portfolio'),('home-staging','Home Staging'),('buying-trips','Buying Trips'),('collection','Collection'),('blog','Journal')]
    links=''.join(f'<a href="{U(path)}">{label}</a>' for path,label in nav)
    return f'''<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#eceae5">{seo_head}<meta name="robots" content="noindex,nofollow,noarchive"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet"><link rel="stylesheet" href="{asset_url('site.css')}"><link rel="stylesheet" href="{asset_url('editorial.css')}"><link rel="stylesheet" href="{asset_url('revamp.css')}"><link rel="stylesheet" href="{asset_url('experience.css')}"><link rel="stylesheet" href="{asset_url('media-stable.css')}"><link rel="stylesheet" href="{asset_url('founder.css')}"><link rel="stylesheet" href="{asset_url('revamp8.css')}"><link rel="stylesheet" href="{asset_url('grand-edition.css')}"><link rel="stylesheet" href="{asset_url('journal.css')}"><link rel="stylesheet" href="{asset_url('portfolio-search.css')}"><link rel="stylesheet" href="{asset_url('interface.css')}"><script defer src="{asset_url('site.js')}"></script><script defer src="{asset_url('journal.js')}"></script><script defer src="{asset_url('revamp.js')}"></script><script defer src="{asset_url('experience.js')}"></script><script defer src="{asset_url('media-stable.js')}"></script><link rel="stylesheet" href="{asset_url('portfolio-edition.css')}"><script defer src="{asset_url('interface.js')}"></script><script defer src="{asset_url('portfolio-edition.js')}"></script><style id="tll-critical-navigation">{CRITICAL_NAV}</style><meta name="tll-interface-release" content="{INTERFACE_RELEASE}"></head>
<body class="x-site" data-interface-release="{INTERFACE_RELEASE}"><a class="skip-link" href="#main">Skip to content</a>
<header class="x-header masthead" id="top"><div class="x-topline x-wrap"><span>THE LUXURY LOOK &nbsp; / &nbsp; INTERIOR DESIGN HOUSE</span><a href="{U('contact')}">PROJECT INQUIRIES ↗</a></div><div class="x-nav-shell x-wrap"><a class="x-wordmark" href="{U()}"><span>THE</span><b>LUXURY LOOK</b><small>DESIGN HOUSE</small></a><a class="x-mobile-inquiry" href="{U('contact')}" aria-label="Inquire about a project">Inquire</a><button class="nav-toggle x-menu-toggle" type="button" aria-label="Open navigation" aria-controls="primary-nav" aria-expanded="false"><span></span><span></span></button><nav id="primary-nav" class="primary-nav x-nav" aria-label="Primary navigation">{links}<details class="x-more"><summary>Explore</summary><div class="x-more-panel"><a href="{U('services')}">All Services</a><a href="{U('builders-and-agents')}">For Builders &amp; Agents</a><a href="{U('home-staging')}">Luxury Home Staging</a><a href="{U('education')}">Education</a><a href="{U('curated-circle')}">The Curated Circle</a><a href="{U('about')}">Meet Kristine</a><a href="{U('the-studio')}">Visit the Studio</a><a href="{U('awards')}">Awards &amp; Recognition</a></div></details><a class="x-nav-cta" href="{U('contact')}">Work With Us <span>↗</span></a></nav></div></header>
<main id="main">{body}</main><footer class="x-footer"><div class="x-footer-top x-wrap">{eyebrow('A NEW CHAPTER STARTS HERE')}<div class="x-footer-hero"><h2>Ready for a home that<br><em>feels like yours?</em></h2>{pill('contact','Begin Your Project',True)}</div></div><div class="x-footer-bottom x-wrap"><div><a class="x-footer-logo" href="{U()}">THE LUXURY LOOK</a><p>Design with intention. Furnished for living.</p></div><nav aria-label="Footer"><a href="{U('services')}">Services</a><a href="{U('portfolio')}">Portfolio</a><a href="{U('buying-trips')}">Buying Trips</a><a href="{U('education')}">Education</a><a href="{U('contact')}">Work with us</a></nav><div><p>4343 N Scottsdale Rd, Suite 150<br>Scottsdale, AZ 85251</p><a href="mailto:kristine@theluxurylook.com">kristine@theluxurylook.com</a><a href="tel:+16025786707">+1 (602) 578-6707</a></div></div><div class="x-footer-legal x-wrap"><small>© 2026 The Luxury Look</small><a href="#top">Back to top ↑</a></div></footer></body></html>'''

def card(p,i=0):
    cls=('wide' if i%6==0 else ('portrait' if i%3==1 else 'landscape'))
    category=CATS.get(p.get('category_slug'),{}).get('title','Selected Work')
    return f'<a class="x-project-card x-project-card--{cls}" data-category-slug="{E(p.get("category_slug"))}" href="{U("portfolios/"+p["slug"])}" aria-label="Explore {E(title(p))}"><figure class="x-project-media x-media x-media--{cls} tll-portfolio-frame" data-portfolio-frame>{portfolio_photo(photourl(p),title(p),preferred=480)}<span class="x-project-open">VIEW CASE STUDY ↗</span></figure><div class="x-project-meta"><div><span>{E(category)}</span><h3>{E(title(p))}</h3></div><span aria-hidden="true">↗</span></div></a>'

def mosaic(projects,fmt='archive',skip=0):
    grid=' tll-portfolio-grid' if fmt in ('archive','category') else ''
    return f'<div class="x-mosaic x-mosaic--{fmt}{grid}">'+''.join(f'<div class="x-mosaic-cell x-mosaic-cell--{i%6}" data-project-wrapper data-project-search="{E((title(p)+' '+str(p.get('location') or '')+' '+CATS.get(p.get('category_slug'),{}).get('title','')).lower())}">{card(p,i)}</div>' for i,p in enumerate(projects[skip:]))+'</div>'
def row_cta(title='Inspired by what you see?',desc='Tell us about the property, the feeling you want to create and where you are in the process.',label='Begin Your Project'):
    return f'<section class="x-next-cta x-wrap x-section"><div>{eyebrow("YOUR NEXT CHAPTER")}{h2(title)}</div><div><p>{E(desc)}</p>{pill("contact",label)}</div></section>'
def home():
    featured=[p for p in PROJECTS if p.get('featured')][:6] or PROJECTS[:6]
    cover=photourl(featured[0]);cat=photourl(featured[1])
    return f'''<section class="x-home-hero x-wrap"><div class="x-home-copy">{eyebrow('THE LUXURY LOOK / DESIGN HOUSE')}<h1>Designed for<br><em>the way luxury</em><br>is lived.</h1><p class="x-lead">Distinctive interiors for primary residences, second homes and homes with a story to tell. Guided by Kristine Vowles and a considered point of view.</p><div class="x-actions">{pill('contact','Begin Your Project')}{A('portfolio','Explore the work')}</div><span class="x-home-index">INTERIORS, FURNISHINGS &amp; MARKET-READY SPACES</span></div><div class="x-home-frame">{video_frame()}{film_button(next((v for v in VIDEOS if v["placement"]=="home"),None),label="Watch the latest film")}<div class="x-film-caption">A STUDY IN CALM, COLLECTED LIVING <span>01 / 04</span></div></div></section>
<section class="x-introduction x-wrap x-section"><div>{eyebrow('01 / AN APPROACH')}<span class="x-rule"></span></div><div class="x-reveal">{h2('Beautiful is the beginning.<br><em>Feeling at home is the point.</em>')}<div class="x-intro-bottom"><p>The most compelling spaces balance proportion, material and personality. Every vision begins with how the space needs to live.</p>{A('design','Meet our design approach')}</div></div></section>
<section class="x-selected x-section"><div class="x-wrap"><div class="x-heading"><div>{eyebrow('02 / THE PORTFOLIO')}{h2('Work worth<br><em>exploring.</em>')}</div><p>Each room is different. Each decision is intentional. Step inside the projects.</p></div>{mosaic(featured,'home')}<div class="x-selection-end"><span>HOMES / TRANSFORMATIONS / MARKET-READY SPACES</span>{A('portfolio','Discover the complete portfolio')}</div></div></section>
{founder_spotlight()}
<section class="x-pathways x-wrap x-section"><div class="x-heading"><div>{eyebrow('04 / FIND YOUR PATH')}{h2('What brings<br><em>you here?</em>')}</div></div><div class="x-pathway-grid"><a class="x-pathway" href="{U('design')}"><span>01 / FOR HOMEOWNERS</span><h3>Design a home<br>to call your own.</h3><p>From concept and renovation to furnishings.</p><b>EXPLORE DESIGN ↗</b></a><a class="x-pathway x-pathway--accent" href="{U('builders-and-agents')}"><span>02 / BUILDERS &amp; AGENTS</span><h3>Make the right<br>first impression.</h3><p>Luxury specifications and market-ready staging.</p><b>VIEW MARKET-READY ↗</b></a><a class="x-pathway" href="{U('collection')}"><span>03 / FURNISHINGS &amp; MORE</span><h3>Furnish it<br>beautifully.</h3><p>Considered furniture and housewares.</p><b>THE COLLECTION ↗</b></a></div></section>
<section class="x-dallas-teaser x-section"><div class="x-wrap x-dallas-teaser-inner">{media(U('media/atelier-motion-poster.jpg').rstrip('/'),'Interiors and sourcing inspiration','portrait')}<div class="x-dallas-teaser-copy x-reveal">{eyebrow('05 / BUYING TRIPS & MARKET EXPERIENCES')}{h2('A more considered<br><em>way to source.</em>')}<p>Dallas Market is one destination in a broader collection of buying trips and custom sourcing journeys.</p>{pill('buying-trips','Explore Buying Trips')}<small>DATES, SCOPE &amp; PRICING CONFIRMED BY INQUIRY.</small></div></div></section>
<section class="x-education-teaser x-wrap x-section"><div>{eyebrow('06 / EDUCATION &amp; WORKSHOPS')}{h2('Knowledge should<br><em>be shared.</em>')}</div><div class="x-education-teaser-right"><p>Learning in interiors, home staging, business strategy and property presentation, informed by Kristine's real-world experience.</p>{A('education','Explore education')}</div></section>{film_feature()}{film_gallery()}{row_cta('Your home deserves<br><em>a point of view.</em>','Share what you are imagining. A compelling space starts with the right conversation.')}'''

def portfolio():
    counts={c['slug']:sum(p['category_slug']==c['slug'] for p in PROJECTS) for c in CATEGORIES}
    buttons=f'<button class="filter-button is-active" data-portfolio-filter="all" aria-pressed="true">All work <span>{len(PROJECTS)}</span></button>'
    buttons+=''.join(f'<button class="filter-button" data-portfolio-filter="{E(c["slug"])}" aria-pressed="false">{E(c["title"])} <span>{counts[c["slug"]]}</span></button>' for c in CATEGORIES)
    featured=next((p for p in PROJECTS if p.get('featured')),PROJECTS[0]);cover=photourl(featured)
    return f'''<section class="x-portfolio-lead x-wrap tll-portfolio-lead"><div>{eyebrow('THE LUXURY LOOK / THE PORTFOLIO')}<h1>Not just rooms.<br><em>Entire stories.</em></h1><p>An edited archive of interiors, staging and spaces shaped for living. Look closer at the details.</p><div class="tll-portfolio-summary"><span><b>{len(PROJECTS)}</b> projects</span><span><b>{len(CATEGORIES)}</b> collections</span></div><a class="x-underlink" href="#browse">Browse the complete portfolio ↓</a></div><div class="x-portfolio-cover x-media x-media--portrait tll-portfolio-frame" data-portfolio-frame>{portfolio_photo(cover,title(featured),True,sizes="(max-width:900px) 100vw, 50vw",width=1200,height=900)}<a class="tll-cover-credit" href="{U("portfolios/"+featured["slug"])}"><small>THE FEATURED PROJECT</small><strong>{E(title(featured))}</strong><span>Explore project</span></a></div></section><section class="x-portfolio-search x-section" id="browse"><div class="x-wrap"><div class="x-heading"><div>{eyebrow('01 / THE COLLECTION')}{h2('Find your<br><em>inspiration.</em>')}</div><p>Explore by discipline. Open any project to see its visual story.</p></div><div class="portfolio-explorer-search"><label for="portfolio-search">Find a project or location</label><input id="portfolio-search" type="search" data-portfolio-search placeholder="Search projects and locations…" autocomplete="off"></div><div class="x-filter-rail" role="group" aria-label="Filter portfolio projects">{buttons}</div>{mosaic(PROJECTS)}<p class="empty-filter" hidden>No projects in this discipline yet.</p></div></section>{row_cta('Inspired by something<br><em>you’ve seen?</em>')}'''

def category(c):
    group=[p for p in PROJECTS if p.get('category_slug')==c['slug']]
    feature=group[0] if group else None
    featured=''
    if feature:
        featured=f'<section class="x-category-feature x-wrap"><div class="x-category-feature-img x-media x-media--landscape tll-portfolio-frame" data-portfolio-frame><a href="{U("portfolios/"+feature["slug"])}">{portfolio_photo(photourl(feature),title(feature),sizes="(max-width:900px) 100vw, 55vw")}</a></div><div>{eyebrow("FEATURED FROM THIS COLLECTION")}{h2(E(title(feature)))}<p>{E(feature.get("summary"))}</p>{A("portfolios/"+feature["slug"],"Explore the case study")}</div></section>'
    image=c.get('hero_image') or photourl(feature) if feature else STOCK[0]
    return f'<section class="x-category-hero tll-category-cover"><div class="x-category-hero-photo x-media x-media--cinema tll-portfolio-frame" data-portfolio-frame>{portfolio_photo(image,c["title"],True,1600,"100vw",1600,900)}</div><div class="x-category-hero-title x-wrap">{eyebrow("PORTFOLIO / "+c["title"])}<h1>{E(c["title"])}</h1><p>{E(c.get("tagline"))}</p><a class="x-pill x-pill--light" href="#gallery">See the work <span>↓</span></a></div></section><section class="x-category-manifesto x-wrap x-section">{eyebrow("A COLLECTION WITH CHARACTER")}<div>{h2("Spaces with<br><em>their own voice.</em>")}<p>{E(c.get("description"))}</p>{A("contact","Discuss this specialty")}</div></section>'+featured+f'<section id="gallery" class="x-category-archive x-wrap x-section"><div class="x-heading"><div>{eyebrow("THE SELECTED ARCHIVE")}{h2("See every<br><em>perspective.</em>")}</div><span>{len(group)} WORKS</span></div>{mosaic(group,"category")}</section>'+row_cta('A fresh point<br><em>of view.</em>')

def project(p):
    c=CATS.get(p.get('category_slug'),{})
    gal=[]
    for i in range(8):
        item=STOCK[(i+len(p['slug']))%len(STOCK)] if i%2==0 else photourl(PROJECTS[(i*3+len(p['slug']))%len(PROJECTS)])
        gal.append(item)
    figures=''.join(f'<figure class="x-gallery-photo x-media tll-portfolio-frame" data-portfolio-frame><button type="button" class="gallery-open" data-gallery-image="{E(src)}" data-gallery-alt="Interior inspiration view {i+1}: {E(title(p))}" aria-label="Enlarge photograph {i+1}">{portfolio_photo(src,"Interior inspiration view "+str(i+1)+": "+title(p),sizes="(max-width:540px) 100vw, (max-width:1000px) 50vw, 33vw")}<span class="tll-gallery-number">{i+1:02d}</span><span class="x-gallery-view">EXPAND IMAGE ↗</span></button></figure>' for i,src in enumerate(gal))
    matches=[z for z in PROJECTS if z!=p and z.get('category_slug')==p.get('category_slug')][:3]
    story=(p.get('story') or 'A considered approach to proportion, materials and the way each space is lived in.').replace('\n','<br>')
    return f'''<article class="x-case tll-portfolio-case"><header class="x-case-header x-wrap"><div>{eyebrow('PORTFOLIO / '+c.get('title','SELECTED WORK'))}<h1>{E(title(p))}</h1><div class="x-case-header-bottom"><span>{E(c.get('title','Selected work'))}</span><a href="#inside" class="x-underlink">Step inside ↓</a></div></div><div class="x-case-header-aside"><p>Designed to be explored.</p><span>PROJECT STUDY / THE LUXURY LOOK</span></div></header><section class="x-case-cover"><div class="x-media x-media--cinema tll-portfolio-frame" data-portfolio-frame>{portfolio_photo(photourl(p),title(p),True,1600,"100vw",1600,900)}<span class="x-case-figcaption">{E(title(p))}<b>01 / PROJECT VIEW</b></span></div></section><nav class="tll-case-navigation x-wrap" aria-label="Explore this project"><a href="#inside">Project notes</a><a href="#photos">Gallery <span>{len(gal)}</span></a><a href="#approach">Design approach</a><a href="{U("portfolio")}">All projects</a></nav><section class="x-case-intro x-wrap x-section" id="inside"><aside>{eyebrow('PROJECT NOTES')}<dl><div><dt>Project</dt><dd>{E(title(p))}</dd></div><div><dt>Discipline</dt><dd>{E(c.get('title'))}</dd></div></dl>{A('contact','Discuss a similar project')}</aside><div>{eyebrow('01 / BEHIND THE SPACE')}{h2('A room can change<br><em>everything.</em>')}<p class="x-lead">{E(p.get('summary'))}</p><div class="x-prose"><p>{E(story)}</p></div><p class="x-image-note">Imagery offers design inspiration.</p></div></section>
<section class="x-case-gallery x-wrap x-section" id="photos"><div class="x-heading"><div>{eyebrow('02 / VISUAL STORY')}{h2('Consider every<br><em>angle.</em>')}</div><span>{len(gal):02d} VIEWS</span></div><div class="x-gallery-rail tll-gallery-grid">{figures}</div><p class="x-gallery-count">{len(gal):02d} VIEWS / DESIGN INSPIRATION</p></section>
<section class="x-case-story x-section" id="approach"><div class="x-wrap">{eyebrow('03 / THE DESIGN APPROACH')}{h2('Beauty with<br><em>a purpose.</em>')}<div class="x-case-story-grid"><div><span>THE BRIEF</span><p>Design starts with understanding how a space needs to feel, function and welcome people.</p></div><div><span>THE APPROACH</span><p>Materials, planning and furnishings are chosen to support how the room will be experienced.</p></div><div><span>THE SCOPE</span><p>Thoughtful layout, furnishings and finishing details bring the whole space together.</p></div></div></div></section><section class="x-case-cta x-section"><div class="x-wrap">{eyebrow('A NEW PROJECT / A NEW POSSIBILITY')}{h2('What could your<br><em>space become?</em>')}{pill('contact','Let’s discuss your project',True)}</div></section></article><section class="x-related x-wrap x-section"><div class="x-heading"><div>{eyebrow('STAY A LITTLE LONGER')}{h2('Keep exploring.')}</div>{A('portfolio','View all projects')}</div><div class="x-related-grid tll-related-grid">{''.join(card(x,i) for i,x in enumerate(matches))}</div></section><div class="lightbox" role="dialog" aria-modal="true" aria-label="Project gallery" aria-hidden="true" hidden><button class="lightbox-close" aria-label="Close">×</button><button class="lightbox-prev" aria-label="Previous">←</button><span class="tll-lightbox-state" role="status"></span><img class="lightbox-image" alt=""><a class="tll-lightbox-original" target="_blank" rel="noopener">Open original</a><button class="lightbox-next" aria-label="Next">→</button><span class="lightbox-count"></span></div>'''

def services():
    rows=''
    for i,s in enumerate(SERVICES):
        img=CATS.get({"interior-design":"interior-design-projects","interior-styling":"interior-styling-projects-the-luxury-look","luxury-residential-staging":"home-staging-projects-the-luxury-look","commercial-staging":"commercial-staging-projects-the-luxury-look","airbnb-staging":"airbnb-staging-the-luxury-look","corporate-branding":"corporate-brandding-projects-the-luxury-look"}.get(s['slug']),{}).get('hero_image',STOCK[0])
        rows+=f'<article class="x-service-chapter"><a class="x-service-chapter-photo x-media x-media--landscape" href="{U("services/"+s["slug"])}"><img src="{E(img)}" width="960" height="720" loading="lazy" alt="Design inspiration for {E(s["title"])}"></a><div class="x-service-chapter-copy">{eyebrow(str(i+1).zfill(2)+" / OUR EXPERTISE")}{h2(E(s["title"]))}<p>{E(s.get("summary"))}</p>{A("services/"+s["slug"],"Explore the service")}</div></article>'
    return f'''<header class="x-services-hero x-wrap"><div>{eyebrow('THE LUXURY LOOK / SERVICES')}<h1>Great design<br><em>changes what</em><br>home feels like.</h1><p>From the first thought to the final piece, we help turn places into environments worth remembering.</p>{pill('contact','Discuss your plans')}</div>{media(CATS['interior-design-projects']['hero_image'],'Interior design layout visual','portrait',True)}</header><section class="x-services-statement x-section x-wrap">{eyebrow('FIND YOUR FIT')}{h2('Not another list of services.<br><em>A way to make your vision real.</em>')}</section><section class="x-services-chapters x-wrap">{rows}</section><section class="x-services-paths x-wrap x-section"><div>{eyebrow('BEYOND THE DESIGN PROJECT')}{h2('Two more ways<br><em>to experience the studio.</em>')}</div><div class="x-services-path-links"><a href="{U('dallas-market')}"><span>CURATED SOURCING</span><strong>Dallas Market Experiences</strong><b>↗</b></a><a href="{U('education')}"><span>KNOWLEDGE &amp; MENTORING</span><strong>Education &amp; Workshops</strong><b>↗</b></a></div></section>'''+row_cta('Every beautiful space<br><em>starts somewhere.</em>')

def service_copy(body):
    """Render the restricted service copy format (headings and paragraphs only)."""
    chunks = re.split(r'(?=^## )', body.strip(), flags=re.M)
    output=[]
    for i,chunk in enumerate((x.strip() for x in chunks if x.strip()),1):
        first,sep,rest=chunk.partition('\n')
        heading=first[3:] if first.startswith('## ') else 'The service'
        text=rest if first.startswith('## ') else chunk
        faq=heading.strip()=='Frequently asked questions'
        content=[]
        for block in re.split(r'\n\s*\n',text.strip()):
            if not block.strip():continue
            if block.startswith('### '):
                title,_,paragraph=block[4:].partition('\n')
                content.append(f'<h3>{E(title)}</h3>')
                if paragraph.strip():content.append(f'<p>{E(paragraph.strip())}</p>')
            else:content.append(f'<p>{E(block.strip())}</p>')
        css=' tll-service-faq' if faq else ''
        idattr=' id="service-faq"' if faq else ''
        label='GOOD TO KNOW' if faq else 'THE DETAILS'
        output.append(f'<section class="tll-service-block{css}"{idattr}><div>{eyebrow(str(i).zfill(2)+" / "+label)}<h2>{E(heading)}</h2></div><div class="x-prose tll-service-copy">{"".join(content)}</div></section>')
    return ''.join(output)

def service(s):
    mapcat={'interior-design':'interior-design-projects','interior-styling':'interior-styling-projects-the-luxury-look','luxury-residential-staging':'home-staging-projects-the-luxury-look','airbnb-staging':'airbnb-staging-the-luxury-look','commercial-staging':'commercial-staging-projects-the-luxury-look','corporate-branding':'corporate-brandding-projects-the-luxury-look'}
    links={'interior-design':('design','Explore full-service design'),'interior-styling':('design','Explore residential design'),'luxury-residential-staging':('home-staging','Explore luxury home staging'),'commercial-staging':('builders-and-agents','Explore builder and agent services'),'airbnb-staging':('collection','Explore curated furnishings'),'corporate-branding':('portfolio','Explore our portfolio')}
    img=CATS.get(mapcat.get(s['slug']),{}).get('hero_image',STOCK[0])
    related=[p for p in PROJECTS if p.get('category_slug')==mapcat.get(s['slug'])][:3]
    extra=A(*links[s['slug']])
    if s['slug']=='luxury-residential-staging':extra+=A('blog/from-drab-to-market-ready---a-living-room-reinvented','Read the Cave Creek staging story')
    portfolio_nav='<a href="#service-work">Selected work ↓</a>' if related else ''
    gallery=f'<section id="service-work" class="x-related x-wrap x-section"><div class="x-heading"><div>{eyebrow("THE PORTFOLIO")}<h2>Work in focus.</h2></div>{A("portfolio","The complete portfolio")}</div><div class="x-related-grid">{"".join(card(p,i) for i,p in enumerate(related))}</div></section>' if related else ''
    return f'''<article class="tll-service-seo"><section class="x-service-feature x-service-feature--{s["sort_order"]%3} x-wrap"><div class="x-service-feature-copy">{eyebrow("THE LUXURY LOOK / SCOTTSDALE, ARIZONA")}<h1>{E(s["title"])}</h1><p class="x-lead">{E(s.get("summary"))}</p><div class="x-actions">{pill("contact","Discuss your project")}<a href="#service-details" class="x-underlink">Explore the service ↓</a></div></div><div class="x-service-feature-img x-media x-media--{"portrait" if s["sort_order"]%3==1 else "landscape"}"><img src="{E(img)}" width="1100" height="850" fetchpriority="high" alt="{E(s["title"])} design inspiration"></div></section>
<nav class="tll-service-index x-wrap" aria-label="On this page"><a href="{U("services")}">All services ↗</a><a href="#service-details">The details ↓</a><a href="#service-faq">Questions ↓</a>{portfolio_nav}</nav>
<div id="service-details" class="x-wrap tll-service-editorial">{service_copy(s.get("body",""))}</div>
<section class="tll-service-proof x-wrap" aria-label="About the studio"><div>{eyebrow("THE STUDIO")}<h2>Design with intention.</h2><p>Founded by Kristine Vowles in 2013, The Luxury Look brings design and real estate experience to the spaces we help shape.</p></div><div>{A("about","Meet our founder")}{A("awards","Awards and recognition")}{extra}</div></section>{gallery}
<section class="x-next-cta x-wrap x-section"><div>{eyebrow("YOUR NEXT CHAPTER")}<h2>Let's talk about<br><em>your space.</em></h2></div><div><p>Tell us about your property, goals and timing. Consultations are by appointment with our Scottsdale studio.</p>{pill("contact","Request a consultation")}<p><a class="x-underlink" href="tel:+16025786707">+1 (602) 578-6707</a></p></div></section></article>'''

def offering_index(kind):
    entries=DALLAS if kind=='dallas' else EDU
    if kind=='dallas':
        rows=''.join(f'<a class="x-market-row" href="{U("dallas-market/"+o["slug"])}"><span>{i+1:02d}</span><div><small>{E(o["audience"])}</small><h3>{E(o["title"])}</h3><p>{E(o["summary"])}</p></div>{media(o["cover_image"],o["title"],"square").replace('class="x-media', 'class="x-market-row-thumb x-media')}<b>↗</b></a>' for i,o in enumerate(entries))
        top=f'<header class="x-market-hero"><div class="x-market-copy">{eyebrow("THE LUXURY LOOK / BUYING EXPERIENCES")}<h1>Know what<br><em>to look for.</em><br>Love what<br>you find.</h1><p>Dallas Market buying and sourcing experiences for people who value a trained eye, a clear direction and the pleasure of discovering something special.</p>{pill("contact","Discuss a buying experience",True)}<small>PRIVATE INQUIRY / DATES &amp; ACCESS CONFIRMED INDIVIDUALLY</small></div><div class="x-market-film">{video_frame()}<div class="x-market-film-caption">DALLAS / SOURCING WITH INTENTION</div></div></header><section class="x-market-intro x-section x-wrap">{eyebrow("01 / THE REASON TO GO")}<div>{h2("A great purchase<br><em>changes the room.</em>")}<p>Buying trips are not about seeing everything. They are about knowing where to focus and how selections will fit the project.</p></div></section><section class="x-market-offerings x-section x-wrap"><div class="x-heading"><div>{eyebrow("02 / EXPLORE THE OFFERINGS")}{h2("The Market Edit.")}</div><p>Options to discuss with the studio. Each itinerary is discussed before engagement.</p></div>{rows}</section><section class="x-market-journey x-section"><div class="x-wrap">{eyebrow("03 / HOW IT BEGINS")}{h2("Arrive with a vision.<br><em>Leave with direction.</em>")}<div class="x-market-steps"><article><span>01</span><h3>Tell us the goal</h3><p>Discuss your priorities and inspiration.</p></article><article><span>02</span><h3>Shape the experience</h3><p>Agree on scope, timing and access.</p></article><article><span>03</span><h3>Bring it home</h3><p>Talk through selections and next steps.</p></article></div></div></section>'
    else:
        acc=''.join(f'<details {"open" if i==0 else ""}><summary><span>{i+1:02d}</span><strong>{E(o["title"])}</strong><b>+</b></summary><div class="x-learning-detail">{media(o["cover_image"],o["title"])}<div><p>{E(o["summary"])}</p><small>{E(o["audience"])}</small>{A("education/"+o["slug"],"Explore this program")}</div></div></details>' for i,o in enumerate(entries))
        top=f'<header class="x-learning-hero x-wrap"><div>{eyebrow("THE LUXURY LOOK / STUDIO EDUCATION")}<h1>The business<br>of beautiful<br><em>spaces.</em></h1><p>A learning collection for people who design, stage, style and build businesses around compelling places.</p><a href="#programs" class="x-pill">Explore the programs <span>↓</span></a></div><div class="x-learning-art x-media x-media--portrait"><img src="{E(entries[0]["cover_image"])}" width="880" height="1200" alt="Design education illustrative image"><div class="x-learning-art-caption"><span>DESIGN</span><span>BUSINESS</span><span>EXPERIENCE</span></div></div></header><section class="x-learning-marquee" aria-hidden="true"><div>LEARN • DESIGN • GROW • CREATE • LEARN • DESIGN • GROW • CREATE •</div></section><section class="x-learning-intro x-wrap x-section">{eyebrow("01 / LEARNING WITH INTENTION")}<div>{h2("Experience is meant<br><em>to be shared.</em>")}<p>Explore visual design and practical thinking for a sustainable service-driven business.</p></div></section><section class="x-learning-programs x-wrap x-section" id="programs"><div class="x-heading"><div>{eyebrow("02 / AREAS OF STUDY")}{h2("Choose your<br><em>next chapter.</em>")}</div></div><div class="x-learning-accordion" data-accordion>{acc}</div></section><section class="x-learning-note x-section"><div class="x-wrap">{eyebrow("CURIOUS ABOUT THE NEXT PROGRAM?")}{h2("Learn what you<br><em>want to build.</em>")}<p>Workshop details and schedules are confirmed by inquiry.</p>{pill("contact","Request program details",True)}</div></section>'
    faq='<section class="x-offering-faq x-wrap x-section"><div class="x-heading"><div>'+eyebrow('BEFORE WE BEGIN')+h2('Good questions.<br><em>Thoughtful answers.</em>')+'</div></div><div class="x-faq-list" data-accordion><details><summary>Are dates and pricing available?<span>+</span></summary><p>Availability, confirmed times and any applicable fees are shared after a direct inquiry.</p></details><details><summary>Can we tailor the format?<span>+</span></summary><p>Share your project or learning goals with the studio to discuss an appropriate approach.</p></details><details><summary>How do I get started?<span>+</span></summary><p>Send a project inquiry with your priorities, location and preferred timing.</p></details></div></section>'
    return top+faq+row_cta('Let’s make<br><em>something happen.</em>','Tell us what matters most. We will discuss the next suitable step.','Make an inquiry')

def offering_detail(o):
    kind=o['kind']; parent='dallas-market' if kind=='dallas' else ('buying-trips' if kind=='buying-trip' else 'education')
    desc=E(o.get('body')).replace('\n\n','</p><p>').replace('\n','<br>')
    return f'<article class="x-offer-detail x-offer-detail--{kind}"><div class="x-wrap x-offer-top"><div class="x-offer-intro">{eyebrow(o["eyebrow"])}<h1>{E(o["title"])}</h1><p class="x-lead">{E(o["summary"])}</p><div class="x-actions">{pill("contact",o["cta"])}<a href="#details" class="x-underlink">Explore the details ↓</a></div></div><div class="x-offer-image x-media x-media--portrait"><img src="{E(o["cover_image"])}" alt="Sourcing and design inspiration" width="900" height="1200"><span>{E(o["eyebrow"])}</span></div></div><section id="details" class="x-offer-story x-section"><div class="x-wrap">{eyebrow("01 / THE EXPERIENCE")}{h2("Tailored to<br><em>your goals.</em>")}<div class="x-offer-description x-prose"><p>{desc}</p></div></div></section><section class="x-offer-takeaway x-wrap x-section">{media(U("media/atelier-motion-poster.jpg").rstrip("/"),"Interior design inspiration") }<div>{eyebrow("02 / THE RIGHT FIT")}{h2("Make every choice<br><em>count.</em>")}<p>{E(o["audience"])}</p>{A("contact","Start a conversation")}</div></section>'+row_cta('A good beginning<br><em>changes everything.</em>','Availability, scope, schedule and any fees are confirmed directly before engagement.',o['cta'])+'</article>'

def editorial_page(p):
    slug=p['path'].strip('/')
    if slug=='about':return founder_about()
    heading={'the-studio':'A place to begin.','awards':'Work that speaks for itself.'}.get(slug,p['title'])
    intro=p.get('intro') or ''
    img=CATS['interior-design-projects'].get('hero_image') or STOCK[0]
    label={'the-studio':'THE DESIGN STUDIO / BY APPOINTMENT','awards':'PRESS / THE DESIGN HOUSE'}.get(slug,p.get('eyebrow') or 'THE LUXURY LOOK')
    body=p.get('body') or 'Contact the studio to explore the details.'
    if slug=='awards':
        intro='Recognition, editorial features and awards are part of the studio story. Our focus remains on meaningful spaces and lasting client relationships.'
        link,action='portfolio','Explore selected projects'
    elif slug=='the-studio':link,action='contact','Arrange a conversation'
    elif 'workshop' in slug:link,action='education','Explore workshops'
    else:link,action='contact','Ask the studio'
    details={'the-studio':'Visit the Scottsdale studio.','awards':'Recognition and the work.','digital-products':'Thoughtful resources.','yacht-interior-design-outfitting':'A considered approach.'}.get(slug,'Explore the details.')
    return f'''<article class="tll-editorial-page"><section class="x-services-hero x-wrap"><div>{eyebrow(label)}<h1>{E(heading)}</h1><p class="x-lead">{E(intro)}</p><div class="x-actions">{pill(link,action)}<a class="x-underlink" href="#details">More details ↓</a></div></div>{media(img,"Interior design inspiration","portrait",True)}</section>
<div id="details" class="x-wrap tll-service-editorial"><section class="tll-service-block"><div>{eyebrow("01 / THE DETAILS")}<h2>{E(details)}</h2></div><div class="x-prose tll-service-copy">{article_markup(body)}<p>{A("services","Explore our services")}</p></div></section></div>
{row_cta('Every great project<br><em>begins somewhere.</em>')}</article>'''

def article_markup(source):
    """Minimal safe renderer for original Webflow markdown; no raw HTML/JS."""
    import re
    out=[];para=[];items=[]
    def flush_para():
        if para:
            out.append('<p>'+E(' '.join(para))+'</p>');para.clear()
    def flush_items():
        if items:
            out.append('<ul>'+''.join('<li>'+E(x)+'</li>' for x in items)+'</ul>');items.clear()
    for line in str(source).splitlines():
        stripped=line.strip()
        if not stripped:
            flush_para();flush_items();continue
        if stripped.startswith(('### ','## ','# ')):
            flush_para();flush_items()
            level=3 if stripped.startswith('### ') else 2 if stripped.startswith('## ') else 2
            value=stripped.lstrip('# ').strip('* ')
            out.append(f'<h{level}>{E(value)}</h{level}>')
        elif stripped.startswith(('- ','* ','• ')):
            flush_para();items.append(stripped[2:].strip())
        else:
            flush_items();para.append(stripped)
    flush_para();flush_items()
    return '\n'.join(out)

def journal_cover(post):
    item=JOURNAL_MEDIA.get(post['slug'],{})
    path=item.get('path',JOURNAL_FALLBACK)
    original=item.get('status') in ('original','recovered')
    if not (ROOT/'public'/path).is_file():path=JOURNAL_FALLBACK;original=False
    return U(path).rstrip('/'),original

def journal_image(post,width,height,loading='lazy'):
    path,original=journal_cover(post)
    alt=('Journal cover for '+post['title']) if original else 'The Luxury Look interior design inspiration'
    return f'<img src="{E(path)}" data-journal-image data-image-fallback="{E(U(JOURNAL_FALLBACK).rstrip("/"))}" width="{width}" height="{height}" loading="{loading}" decoding="async" alt="{E(alt)}">'

def journal():
    categories=['All','Interior Design','Home Staging','Real Estate','Travel & Living','Seasonal Living']
    buttons=''.join(f'<button type="button" data-journal-category="{E(c)}" aria-pressed="{"true" if i==0 else "false"}" class="{"is-active" if i==0 else ""}">{E(c)}</button>' for i,c in enumerate(categories))
    cards=''
    for i,p in enumerate(JOURNAL_ARCHIVE):
        slug=p['slug'];category=p.get('category') or 'Design'
        cards+=f'''<a class="journal-entry" href="{U('blog/'+slug)}" data-journal-entry data-journal-category-value="{E(category)}" data-journal-search="{E((p['title']+' '+p.get('excerpt','')).lower())}">
          <div class="journal-entry-image">{journal_image(p,900,620,"eager" if i<3 else "lazy")}</div>
          <div class="journal-entry-caption"><span>{E(category)} / THE JOURNAL</span><h3>{E(p['title'])}</h3><p>{E(p.get('excerpt',''))}</p><b>Read the article ↗</b></div></a>'''
    return f'''<section class="x-portfolio-lead x-wrap"><div>{eyebrow("THE JOURNAL / DESIGN & LIVING")}<h1>Notes on the<br><em>art of living well.</em></h1><p>Stories on interiors, luxury staging, home ownership, travel and inspired living.</p>{A('contact','Work with the studio')}</div><div class="x-media x-media--portrait">{journal_image(JOURNAL_ARCHIVE[0],920,1180,"eager")}</div></section>
<section class="x-wrap journal-explore x-section"><div class="x-heading"><div>{eyebrow("FROM THE JOURNAL")}<h2>Explore the<br><em>Journal.</em></h2></div><p>Explore {len(JOURNAL_ARCHIVE)} stories on interiors, design, real estate and thoughtful living.</p></div>
<div class="journal-tools"><label for="journal-search">Search stories</label><input id="journal-search" type="search" placeholder="Try staging, design, travel…" autocomplete="off" data-journal-search-input><div class="journal-filters" role="group" aria-label="Article topics">{buttons}</div></div>
<div class="journal-list" id="stories">{cards}</div><p class="journal-empty" data-journal-empty hidden>No stories match your search. Try another topic.</p></section>'''

def journal_post(x):
    slug=x['path'].rsplit('/',1)[-1]
    p=JOURNAL_BY_SLUG.get(slug)
    if not p:return f'<section class="x-wrap x-section"><h1>Explore our Journal</h1><p>Discover more inspiration and thoughtful design ideas from our Journal.</p>{A("blog","Return to the Journal")}</section>'
    body=article_markup(p['body'])
    _,original=journal_cover(p)
    category=p.get('category','The Journal')
    words=len(p['body'].split());mins=max(1,round(words/210))
    related=[z for z in JOURNAL_ARCHIVE if z['slug']!=slug and z.get('category')==category][:3]
    relatedLinks=''.join(f'<a href="{U("blog/"+z["slug"])}">{E(z["title"])} ↗</a>' for z in related)
    return f'''<article class="journal-article"><header class="journal-article-header x-wrap">{eyebrow("THE LUXURY LOOK / THE JOURNAL / "+category)}
      <h1>{E(p['title'])}</h1><p>{E(p['excerpt'])}</p><div class="journal-article-meta"><span>{mins} MIN READ</span> <a href="{U('blog')}">All Journal stories ↗</a></div></header>
      <figure class="journal-article-hero">{journal_image(p,1600,850,"eager")}<figcaption>THE LUXURY LOOK / JOURNAL{" / ILLUSTRATIVE IMAGE" if not original else ""}</figcaption></figure>
      <div class="journal-article-layout x-wrap" id="story"><aside><span class="x-eyebrow">IN THIS ARTICLE</span><nav data-article-toc aria-label="Article contents"></nav><p>Discover more ideas, perspectives and inspiration from The Luxury Look.</p></aside>
      <div class="journal-article-body" data-article-body>{body}</div></div>
      <section class="journal-related x-wrap x-section"><span class="x-eyebrow">CONTINUE READING</span><h2>More from<br><em>the Journal.</em></h2><div>{relatedLinks if relatedLinks else A('blog','Browse all stories')}</div></section>
      </article><div class="journal-read-progress" aria-hidden="true" data-reading-progress></div>'''

def page_extra(path):
    if path=='design':return f'<section class="x-services-hero x-wrap"><div>{eyebrow("THE LUXURY LOOK / FULL-SERVICE DESIGN")}<h1>Design for<br><em>a life well lived.</em></h1><p>Full-service interiors for primary homes, second homes, luxury renovations and considered finishing details.</p>{pill("contact","Begin a design project")}</div>{media(STOCK[2],"Interior design inspiration","portrait")}</section>'+row_cta('Make the space<br><em>unmistakably yours.</em>')
    if path=='builders-and-agents':return f'<section class="x-category-hero"><div class="x-category-hero-photo x-media x-media--cinema"><img src="{E(STOCK[4])}" alt="Luxury property inspiration" width="1600" height="900"></div><div class="x-category-hero-title x-wrap">{eyebrow("LUXURY SPECS & MARKET-READY") }<h1>Designed to sell.<br><em>Staged to stay with you.</em></h1><p>For builders, developers and real-estate professionals who need a home to make a lasting impression.</p>{pill("contact","Discuss your property",True)}</div></section>'+row_cta('Give buyers<br><em>a reason to remember.</em>')
    if path=='collection':return f'<section class="x-services-hero x-wrap"><div>{eyebrow("THE COLLECTION / FURNISHINGS & HOUSEWARES") }<h1>The finishing<br><em>touches matter.</em></h1><p>Furniture and housewares make a space complete. Explore the collection and discuss furnishing support with the studio.</p><a class="x-underlink" href="https://heyzine.com/flip-book/a228d0b91d.html#page/78" target="_blank" rel="noopener noreferrer">View the collection lookbook ↗</a></div>{media(STOCK[1],"Furnishing and styling inspiration","portrait")}</section>'+row_cta('Bring the whole<br><em>home together.</em>')
    if path=='curated-circle':return f'<section class="x-market-hero"><div class="x-market-copy">{eyebrow("THE CURATED CIRCLE / COMMUNITY & LIVING")}<h1>More than a home.<br><em>A world of ideas.</em></h1><p>A place for people drawn to considered design, sourcing and thoughtful living. Connect with the studio to learn more.</p>{pill("contact","Register interest",True)}</div><div class="x-market-film">{video_frame()}</div></section>'+row_cta('Stay close to<br><em>beautiful ideas.</em>')
    return ''

def contact():
    return f'<section class="x-market-hero"><div class="x-market-copy">{eyebrow("WORK WITH US / THE LUXURY LOOK")}<h1>Every beautiful<br><em>home begins</em><br>with a conversation.</h1><p>Design, staging, buying experiences and learning. Tell us what you are imagining and we will help shape the next step.</p><a class="x-pill x-pill--light" href="mailto:kristine@theluxurylook.com?subject=New%20Project%20Inquiry">Email the studio ↗</a></div><div class="x-market-film">{video_frame()}</div></section><section class="x-market-intro x-wrap x-section">{eyebrow("CONTACT THE STUDIO")}<div>{h2("Tell us about<br><em>your project.</em>")}<p>Reach our Scottsdale studio by email or phone. Share what you have in mind, and we will help you explore the next step.</p><p><a href="mailto:kristine@theluxurylook.com">kristine@theluxurylook.com</a><br><a href="tel:+16025786707">+1 (602) 578-6707</a></p></div></section>'

def write(path,text):
    out=DEST/path;out.parent.mkdir(parents=True,exist_ok=True);out.write_text(text,encoding='utf-8')
def main():
    if DEST.exists():shutil.rmtree(DEST)
    shutil.copytree(ROOT/'public/assets',DEST/'assets')
    shutil.copytree(ROOT/'public/media',DEST/'media',ignore=shutil.ignore_patterns('atelier-motion.mp4'))
    write('.nojekyll','');write('robots.txt','User-agent: *\nDisallow: /\n')
    rendered=set()
    def output(path,heading,content):
        rel=path.strip('/');name=(rel+'/index.html') if rel else 'index.html'
        global CURRENT_PATH
        CURRENT_PATH='/' + rel if rel else '/'
        write(name,shell(heading,content));rendered.add('/'+rel if rel else '/')
    output('/','Home',home());output('portfolio','The Portfolio',portfolio())
    output('buying-trips','Buying Trips',buying_trips())
    output('home-staging','Luxury Home Staging',_r8.page('home-staging',globals()))
    for cat in CATEGORIES:output('portfolio/'+cat['slug'],cat['title'],category(cat))
    for item in PROJECTS:output('portfolios/'+item['slug'],title(item),project(item))
    output('services','Services',services()+film_feature()+film_gallery())
    for item in SERVICES:output('services/'+item['slug'],item['title'],service(item))
    for k in ['dallas','education']:
        slug='dallas-market' if k=='dallas' else 'education'
        output(slug,'Dallas Market Buying Experiences' if k=='dallas' else 'Education & Workshops',offering_index(k))
        if k=='dallas':output('buying-trips/dallas-market','Dallas Market / Buying Trips',offering_index(k))
        for o in OFFERINGS:
            if o['kind']==k:output(slug+'/'+o['slug'],o['title'],offering_detail(o))
    for o in BUYING:output('buying-trips/'+o['slug'],o['title'],offering_detail(o))
    for k in ['design','builders-and-agents','collection','curated-circle']:output(k,k.replace('-',' ').title(),page_extra(k))
    for p in PAGES:
        if p['path']=='/contact' or p['path'] in rendered:continue
        output(p['path'],p['title'],editorial_page(p))
    output('contact','Contact The Studio',contact());output('blog','The Journal',journal())
    for item in LEGACY:
        if item['path'].startswith('/blog/'):output(item['path'],item['path'].split('/')[-1].replace('-',' ').title(),journal_post(item))
    # The November 2026 article exists on the public blog but was absent from the original XML inventory.
    # Preserve its actual permalink without altering the 96-URL migration inventory.
    for post in JOURNAL_ARCHIVE:
        article_path='/blog/'+post['slug']
        if article_path not in rendered:
            output(article_path,post['title'],journal_post({'path':article_path}))
    for item in LEGACY:
        if item['path'] not in rendered:
            # Retain exact original paths for audit but never pretend commerce or old
            # templates are functional while the migration is under review.
            msg=f'<section class="tll-utility-page x-wrap x-section">{eyebrow("THE LUXURY LOOK")}<h1>Find the right<br><em>direction.</em></h1><p>Looking for a particular service or resource? Connect with our studio to find the right information.</p><div class="x-actions">{pill("contact","Contact the studio")}{A("services","Explore our services")}</div></section>'
            output(item['path'],'Explore The Luxury Look',msg)
    CURRENT_PATH='/404.html'
    write('404.html',shell('Page Not Found',f'<section class="x-portfolio-lead x-wrap"><div>{eyebrow("PAGE NOT FOUND")}<h1>Find a new<br><em>direction.</em></h1>{A("portfolio","Browse the portfolio")}</div></section>'))
    archive=(DEST/'portfolio/index.html').read_text('utf-8')
    for p in PROJECTS:
        name=E(title(p));old=E(p['title']);
        assert f'<h3>{name}</h3>' in archive, f'Working name missing in preview card: {p["slug"]}'
        if name!=old:assert f'<h3>{old}</h3>' not in archive, f'Stale project card: {p["slug"]}'
        assert (DEST/'portfolios'/p['slug']/'index.html').exists()
    assert not any('atelier-motion.mp4' in f.read_text('utf-8') for f in DEST.rglob('*.html')), 'Zooming video source must not be rendered'
    assert (DEST/'buying-trips/index.html').exists() and (DEST/'buying-trips/dallas-market/index.html').exists()
    assert (DEST/'home-staging/index.html').exists()
    assert 'media-stable.css' in (DEST/'index.html').read_text('utf-8')
    print(f'Experience preview PASS: {len(rendered)} pages, {len(PROJECTS)} uniquely named projects, {len(DALLAS)} Dallas offerings, {len(EDU)} education tracks, all original paths reserved.')

import revamp8_preview as _r8
_oldhome=home
_oldbuy=buying_trips
_oldextra=page_extra
def home():return _r8.home(_oldhome(),globals())
def buying_trips():return _r8.buying(_oldbuy(),globals())
def page_extra(path):return _r8.page(path,globals()) if path in ['design','builders-and-agents','collection'] else _oldextra(path)

if __name__=='__main__':main()
