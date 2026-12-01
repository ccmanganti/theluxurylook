/* Progressive enhancement: actual, self-hosted icon font; no SVG or third-party JS. */
(()=>{
  'use strict';
  const $=(s,root=document)=>root.querySelector(s), $$=(s,root=document)=>[...root.querySelectorAll(s)];
  const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  const mobile=matchMedia('(max-width:1199px)');
  const nav=$('#primary-nav'),toggle=$('.x-menu-toggle'),header=$('.x-header');
  const onPage=location.pathname.replace(/\/$/,'');
  $$('a[href]',nav||document.createElement('nav')).forEach(a=>{try{if(new URL(a.href).pathname.replace(/\/$/,'')===onPage)a.setAttribute('aria-current','page')}catch{}});
  const closeMenu=(focus=false)=>{if(!nav||!toggle)return;nav.classList.remove('is-open');toggle.setAttribute('aria-expanded','false');toggle.setAttribute('aria-label','Open navigation');$$('details[open]',nav).forEach(d=>d.open=false);if(focus)toggle.focus()};
  if(nav&&toggle){
    let wasOpen=false;
    toggle.addEventListener('click',()=>{wasOpen=toggle.getAttribute('aria-expanded')==='true';if(!wasOpen)$$('details[open]',nav).forEach(d=>d.open=false)});
    document.addEventListener('click',e=>{if(mobile.matches&&nav.classList.contains('is-open')&&!header?.contains(e.target)){closeMenu();wasOpen=false}});
    document.addEventListener('keydown',e=>{if(e.key==='Escape'&&wasOpen){closeMenu(true);wasOpen=false}});
    nav.addEventListener('click',e=>{if(e.target.closest('a'))wasOpen=false});
    mobile.addEventListener?.('change',()=>{closeMenu();wasOpen=false});
  }
  // Make the long service FAQ easier to scan. Content remains in HTML and visible without JS.
  $$('.tll-service-faq .tll-service-copy').forEach(root=>{
    const nodes=[...root.children];
    for(const heading of nodes.filter(n=>n.tagName==='H3')){
      const details=document.createElement('details'),summary=document.createElement('summary');
      summary.textContent=heading.textContent;details.append(summary);heading.before(details);
      let next=heading.nextElementSibling;
      while(next&&next.tagName!=='H3'){const after=next.nextElementSibling;details.append(next);next=after}
      heading.remove();
    }
  });
  // Only animate off-screen sections; never hide content already visible or on reduced-motion devices.
  if(!reduced.matches&&'IntersectionObserver' in window){
    const observer=new IntersectionObserver((entries,obs)=>{for(const e of entries)if(e.isIntersecting){e.target.classList.add('is-visible');obs.unobserve(e.target)}},{rootMargin:'0px 0px 35px 0px',threshold:.02});
    $$('main .x-section:not(.x-reveal),main .tll-service-block,main .x-service-chapter,main .tll-service-proof').forEach(el=>{
      if(el.getBoundingClientRect().top>innerHeight+55){el.classList.add('tll-reveal','is-pending');observer.observe(el)}
    });
    reduced.addEventListener?.('change',()=>{if(reduced.matches)$$('.tll-reveal').forEach(el=>el.classList.add('is-visible'))});
  }
  // A desktop dropdown is a disclosure, not a second navigation menu.
  const explore=$('.x-more');
  if(explore){
    document.addEventListener('click',e=>{if(explore.open&&!explore.contains(e.target))explore.open=false});
    document.addEventListener('keydown',e=>{if(e.key==='Escape'&&explore.open){explore.open=false;if(!mobile.matches)explore.querySelector('summary')?.focus()}});
  }
  // Keep keyboard navigation within an open gallery or film dialog.
  document.addEventListener('keydown',e=>{
    if(e.key!=='Tab')return;
    const dialog=$('.lightbox:not([hidden]),.x-video-overlay');
    if(!dialog)return;
    const items=$$('button:not([disabled]),a[href],iframe,[tabindex="0"]',dialog).filter(el=>el.getClientRects().length);
    if(!items.length)return;
    const first=items[0],last=items[items.length-1];
    if(e.shiftKey&&(document.activeElement===first||!dialog.contains(document.activeElement))){e.preventDefault();last.focus()}
    else if(!e.shiftKey&&(document.activeElement===last||!dialog.contains(document.activeElement))){e.preventDefault();first.focus()}
  });
  const lightbox=$('.lightbox');
  if(lightbox){
    const counter=$('.lightbox-count',lightbox);
    if(counter){counter.setAttribute('role','status');counter.setAttribute('aria-live','polite')}
    const image=$('.lightbox-image',lightbox);
    let touch=null;
    image?.addEventListener('touchstart',e=>{const p=e.touches[0];touch=p?{x:p.clientX,y:p.clientY}:null},{passive:true});
    image?.addEventListener('touchend',e=>{
      const p=e.changedTouches[0];if(!touch||!p)return;
      const dx=p.clientX-touch.x,dy=p.clientY-touch.y;touch=null;
      if(Math.abs(dx)>45&&Math.abs(dx)>Math.abs(dy)*1.3)$(dx<0?'.lightbox-next':'.lightbox-prev',lightbox)?.click();
    },{passive:true});
    image?.addEventListener('touchcancel',()=>{touch=null},{passive:true});
  }
  // On-page service links get a selected state as their sections come into view.
  const sectionLinks=$$('.tll-service-index a[href^="#"]');
  if(sectionLinks.length&&'IntersectionObserver' in window){
    const setActive=id=>sectionLinks.forEach(a=>{if(a.hash==='#'+id)a.setAttribute('aria-current','location');else a.removeAttribute('aria-current')});
    sectionLinks.forEach(a=>a.addEventListener('click',()=>setActive(a.hash.slice(1))));
    const sections=sectionLinks.map(a=>document.getElementById(a.hash.slice(1))).filter(Boolean);
    const update=()=>{let current=sections[0];for(const s of sections)if(s.getBoundingClientRect().top<=Math.min(innerHeight*.4,220))current=s;if(current)setActive(current.id)};
    let queued=false;const schedule=()=>{if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;update()})};
    addEventListener('scroll',schedule,{passive:true});addEventListener('resize',schedule,{passive:true});update();
  }
  const icon=name=>{const i=document.createElement('span');i.className='tll-icon';i.dataset.icon=name;i.setAttribute('aria-hidden','true');return i};
  const routeIcon=label=>{
    const t=label.toLowerCase();
    if(/home staging|vacant|occupied/.test(t))return 'house-door';
    if(/commercial|real estate/.test(t))return 'building';
    if(/builder|corporate|brand/.test(t))return 'briefcase';
    if(/interior design|styling|design/.test(t))return 'palette';
    if(/portfolio|all work|all services/.test(t))return 'grid';
    if(/buying|travel|market/.test(t))return 'suitcase-lg';
    if(/collection|furnishing/.test(t))return 'bag';
    if(/journal|stories/.test(t))return 'journal-text';
    if(/education|workshop/.test(t))return 'book';
    if(/curated circle|community/.test(t))return 'people';
    if(/kristine|founder/.test(t))return 'person';
    if(/award/.test(t))return 'award';
    if(/airbnb|vacation rental/.test(t))return 'house-door';
    if(/inquire|inquiry|work with|contact|consultation/.test(t))return 'chat-dots';
    return 'compass';
  };
  // Strip decorative navigation glyphs. Keep directional symbols only when direction is the action.
  const stripTrailing=root=>{
    const walk=document.createTreeWalker(root,NodeFilter.SHOW_TEXT);const nodes=[];let n;
    while(n=walk.nextNode())if(!n.parentElement.closest('.tll-icon')&&n.nodeValue.trim())nodes.push(n);
    const last=nodes.at(-1);if(!last)return null;
    const m=last.nodeValue.match(/([↗→←↓↑×✕▶✓＋+])\s*$/);if(!m)return null;
    last.nodeValue=last.nodeValue.slice(0,m.index).trimEnd();
    if(!last.nodeValue&&last.parentElement!==root&&last.parentElement.children.length===0&&last.parentElement.textContent.trim()==='')last.parentElement.remove();
    return m[1];
  };
  const contextualIcon=(el,symbol)=>{
    const a=el.closest('a'),label=el.textContent.trim().toLowerCase(),raw=a?.getAttribute('href')||'';
    const href=raw.startsWith('#')||/^(tel|mailto):/.test(raw)?raw:(raw.split(/[?#]/)[0].replace(/\/$/,'')+'/');
    if(el.matches('.x-project-open'))return 'images';
    if(el.matches('button[type=submit]')&&/search/.test(label))return 'search';
    if(el.matches('.x-project-meta>span'))return null;
    if(el.matches('.x-video-overlay__close'))return 'x-lg';
    if(el.matches('.x-founder-film-link')||el.closest('[data-video-url],[data-youtube-url]'))return 'play-fill';
    if(href==='#top')return 'arrow-up';
    if(href.startsWith('#'))return 'chevron-down';
    if(a?.target==='_blank')return 'box-arrow-up-right';
    if(href.startsWith('tel:'))return 'telephone';
    if(href.startsWith('mailto:'))return 'envelope';
    if(/consultation|schedule|appointment|book a/.test(label))return 'calendar3';
    if(/contact(?:\/|\?|$)/.test(href)||/inquir|begin your project|discuss|work with|let.s talk/.test(label))return 'chat-dots';
    if(/portfolios?\//.test(href)||/portfolio|case study|selected work/.test(label))return 'images';
    if(/about\//.test(href)||/kristine|founder/.test(label))return 'person';
    if(/awards?\//.test(href)||/awards|recognition/.test(label))return 'award';
    if(/blog\//.test(href)||/article|journal|read the|story/.test(label))return 'journal-text';
    if(/buying-trips|dallas-market/.test(href))return 'suitcase-lg';
    if(/education\//.test(href))return 'book';
    if(/collection\//.test(href))return 'bag';
    if(/curated-circle/.test(href))return 'people';
    if(/builders-and-agents|corporate-branding/.test(href))return 'briefcase';
    if(/home-staging|residential-staging|airbnb/.test(href))return 'house-door';
    if(/commercial-staging/.test(href))return 'building';
    if(/design\/|interior-styling/.test(href))return 'palette';
    if(/services\//.test(href))return 'grid';
    if(symbol==='▶')return 'play-fill';
    if(symbol==='✓')return 'check2';
    if(symbol==='×'||symbol==='✕')return 'x-lg';
    // Text-only links are deliberate: not every link needs an icon.
    return null;
  };
  const contextualize=el=>{
    if(el.querySelector('.tll-icon'))return;
    const symbol=stripTrailing(el);
    if(el.matches('.x-project-meta>span')){if(symbol)el.hidden=true;return}
    if(!symbol&&!el.matches('.x-pill,.lux-btn,.x-nav-cta,.x-project-open,.x-founder-film-link'))return;
    const name=contextualIcon(el,symbol);
    if(name){el.append(icon(name));el.classList.add('tll-has-context-icon')}
  };
  const leading=(root,name)=>{if(!root||root.querySelector('.tll-icon'))return;root.prepend(icon(name),document.createTextNode(' '))};
  const replaceOnly=(root,name)=>{if(!root)return;root.replaceChildren(icon(name));root.classList.add('tll-icon-only')};
  const enhance=()=>{
    if(toggle){replaceOnly(toggle,toggle.getAttribute('aria-expanded')==='true'?'x-lg':'list');
      new MutationObserver(()=>{const i=$('.tll-icon',toggle);if(i)i.dataset.icon=toggle.getAttribute('aria-expanded')==='true'?'x-lg':'list'}).observe(toggle,{attributes:true,attributeFilter:['aria-expanded']})}
    $$('.x-nav>a:not(.x-nav-cta),.x-more-panel a').forEach(a=>{
      const i=icon(routeIcon(a.textContent));i.classList.add('tll-nav-icon');a.prepend(i);
    });
    leading($('.x-mobile-inquiry'),'chat-dots');
    $$('.x-footer-bottom a[href^="mailto:"],a[href^="tel:"]').forEach(a=>leading(a,a.href.startsWith('tel:')?'telephone':'envelope'));
    $$('.x-pill,.x-underlink,.lux-btn,.lux-line-action,.lux-text-link,.under-link,.button-ink,.x-nav-cta,.x-topline a,.x-project-open,.x-project-meta>span,.tll-service-index a,.x-footer-legal a,.x-pathway b,.x-service-chapter-copy a,.r8-home-nav a,.journal-entry b,.journal-entry span,.x-founder-film-link,.x-services-path-links b').forEach(contextualize);
    // Remaining plain action links with a trailing arrow receive the same contextual treatment.
    $$('main a:not(.x-project-card):not(.journal-entry):not(.x-pathway):not(.x-pill):not(.x-underlink)').filter(a=>!a.querySelector('img,h1,h2,h3,p,article,section')&&/[↗→↓↑]\s*$/.test(a.textContent)).forEach(contextualize);
    $$('[data-portfolio-search],[data-journal-search-input],.tll-utility-page input[type=search]').forEach(input=>{
      if(input.parentElement.classList.contains('tll-search-field'))return;
      const wrap=document.createElement('span');wrap.className='tll-search-field';input.before(wrap);wrap.append(icon('search'),input);
    });
    $$('[data-portfolio-filter],[data-journal-category]').forEach(b=>leading(b,routeIcon(b.textContent)));
    $$('.x-more summary,.x-learning-accordion summary,.x-faq-list summary,.seo-studio-faq summary,.tll-service-faq details summary').forEach(s=>{
      const old=[...s.children].at(-1);
      if(old&&/^[+＋↗⌄▼−–-]$/.test(old.textContent.trim()))old.remove();
      const i=icon(s.matches('.x-more summary')?'chevron-down':'plus-lg');i.classList.add('tll-accordion-icon');s.append(i);
      const d=s.closest('details');if(d){const sync=()=>i.dataset.icon=d.open?'dash-lg':(s.matches('.x-more summary')?'chevron-down':'plus-lg');d.addEventListener('toggle',sync);sync()}
    });
    $$('.x-play-icon').forEach(el=>replaceOnly(el,'play-fill'));
    $$('.lightbox-close').forEach(el=>replaceOnly(el,'x-lg'));
    $$('.lightbox-prev').forEach(el=>replaceOnly(el,'chevron-left'));
    $$('.lightbox-next').forEach(el=>replaceOnly(el,'chevron-right'));
    $$('[data-gallery-image]').forEach(b=>{const badge=document.createElement('span');badge.className='tll-gallery-icon';badge.setAttribute('aria-hidden','true');badge.append(icon('arrows-fullscreen'));b.append(badge)});
    $$('[data-copy-article-link]').forEach(b=>leading(b,'link-45deg'));
    // Keep the current result count and a one-tap reset close to the search controls.
    const addFilterStatus=({rail,input,cards,all,unit,after})=>{
      if(!rail||!cards.length||!after)return;
      const row=document.createElement('div');row.className='tll-filter-status';
      const status=document.createElement('span');status.setAttribute('role','status');status.setAttribute('aria-live','polite');
      const reset=document.createElement('button');reset.type='button';reset.className='tll-filter-reset';reset.append(icon('x-lg'),document.createTextNode(' Reset filters'));
      row.append(status,reset);after.after(row);
      const update=()=>{
        const visible=cards.filter(el=>!el.hidden&&!el.querySelector('[data-category-slug][hidden]')).length;
        status.textContent=visible+' '+(visible===1?unit:unit==='story'?'stories':unit+'s')+' found';
        reset.hidden=!(input?.value.trim()||all?.getAttribute('aria-pressed')==='false');
      };
      reset.addEventListener('click',()=>{if(input){input.value='';input.dispatchEvent(new Event('input',{bubbles:true}))}all?.click();update();input?.focus()});
      rail.addEventListener('click',e=>{if(e.target.closest('button'))update()});
      input?.addEventListener('input',update);
      update();
    };
    const portfolioRail=$('.x-filter-rail'),journalRail=$('.journal-filters');
    addFilterStatus({rail:portfolioRail,input:$('[data-portfolio-search]'),cards:$$('.x-mosaic-cell[data-project-wrapper]'),all:$('[data-portfolio-filter="all"]'),unit:'project',after:portfolioRail});
    addFilterStatus({rail:journalRail,input:$('[data-journal-search-input]'),cards:$$('[data-journal-entry]'),all:$('[data-journal-category="All"]'),unit:'story',after:journalRail?.closest('.journal-tools')||journalRail});
    // A compact, contextual return control is useful on long editorial pages.
    const top=document.createElement('button');top.type='button';top.className='tll-top';top.setAttribute('aria-label','Back to top');top.title='Back to top';top.append(icon('arrow-up'));top.hidden=true;
    document.body.append(top);
    top.addEventListener('click',()=>{window.scrollTo({top:0,behavior:reduced.matches?'auto':'smooth'});const home=$('.x-wordmark');if(home)home.focus({preventScroll:true})});
    let topQueued=false;const syncTop=()=>{top.hidden=scrollY<850||!!$('.lightbox:not([hidden]),.x-video-overlay,.x-nav.is-open');topQueued=false};
    addEventListener('scroll',()=>{if(!topQueued){topQueued=true;requestAnimationFrame(syncTop)}},{passive:true});
    new MutationObserver(syncTop).observe(document.body,{childList:true});
    if(lightbox)new MutationObserver(syncTop).observe(lightbox,{attributes:true,attributeFilter:['hidden']});
    if(nav)new MutationObserver(syncTop).observe(nav,{attributes:true,attributeFilter:['class']});
    syncTop();
    // Overlay is created by the existing video handler, so upgrade its close control on insertion.
    const mo=new MutationObserver(records=>{for(const r of records)for(const n of r.addedNodes)if(n.nodeType===1&&n.matches('.x-video-overlay')){const close=$('.x-video-overlay__close',n);if(close)contextualize(close)}});
    mo.observe(document.body,{childList:true});
    document.documentElement.classList.add('tll-icons-ready');
  };
  // Preserve original, accessible text glyphs if the local icon font ever fails.
  if(document.fonts?.load)document.fonts.load('16px TLLIcons','\uf479').then(fonts=>{if(fonts.length)enhance()},()=>{});
})();
