/* Progressive enhancement: actual, self-hosted icon font; no SVG or third-party JS. */
(()=>{
  'use strict';
  const $=(s,root=document)=>root.querySelector(s), $$=(s,root=document)=>[...root.querySelectorAll(s)];
  const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  const mobile=matchMedia('(max-width:1300px)');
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
  const replaceTrailing=(root)=>{const chars={'↗':'arrow-up-right','→':'arrow-right','←':'arrow-left','↓':'arrow-down','↑':'arrow-up','×':'x-lg','✕':'x-lg','▶':'play-fill','✓':'check2','＋':'plus-lg','+':'plus-lg'};
    const walk=document.createTreeWalker(root,NodeFilter.SHOW_TEXT);const text=[];let n;
    while(n=walk.nextNode())if(!n.parentElement.closest('.tll-icon'))text.push(n);
    const last=text.at(-1);if(!last)return false;const m=last.nodeValue.match(/([↗→←↓↑×✕▶✓＋+])\s*$/);if(!m)return false;
    last.nodeValue=last.nodeValue.slice(0,m.index).trimEnd();last.after(icon(chars[m[1]]));return true};
  const leading=(root,name)=>{if(!root||root.querySelector('.tll-icon'))return;root.prepend(icon(name),document.createTextNode(' '))};
  const replaceOnly=(root,name)=>{if(!root)return;root.replaceChildren(icon(name));root.classList.add('tll-icon-only')};
  const enhance=()=>{
    document.documentElement.classList.add('tll-icons-ready');
    if(toggle){replaceOnly(toggle,toggle.getAttribute('aria-expanded')==='true'?'x-lg':'list');
      new MutationObserver(()=>{const i=$('.tll-icon',toggle);if(i)i.dataset.icon=toggle.getAttribute('aria-expanded')==='true'?'x-lg':'list'}).observe(toggle,{attributes:true,attributeFilter:['aria-expanded']})}
    $$('.x-nav>a:not(.x-nav-cta),.x-more-panel a').forEach(a=>{
      const i=icon(routeIcon(a.textContent));i.classList.add('tll-nav-icon');a.prepend(i);
    });
    leading($('.x-mobile-inquiry'),'chat-dots');
    $$('.x-footer-bottom a[href^="mailto:"],a[href^="tel:"]').forEach(a=>leading(a,a.href.startsWith('tel:')?'telephone':'envelope'));
    $$('.x-pill,.x-underlink,.x-nav-cta,.x-topline a,.x-project-open,.x-project-meta>span,.tll-service-index a,.x-footer-legal a,.x-pathway b,.x-service-chapter-copy a,.r8-home-nav a,.journal-entry span,.x-founder-film-link').forEach(el=>replaceTrailing(el));
    $$('.x-pill,.x-nav-cta').forEach(el=>{if(!el.querySelector('.tll-icon'))el.append(icon(el.hash?'arrow-down':'arrow-up-right'))});
    $$('[data-portfolio-search],[data-journal-search-input]').forEach(input=>{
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
    // Overlay is created by the existing video handler, so upgrade its close control on insertion.
    const mo=new MutationObserver(records=>{for(const r of records)for(const n of r.addedNodes)if(n.nodeType===1&&n.matches('.x-video-overlay')){const close=$('.x-video-overlay__close',n);if(close)replaceTrailing(close)}});
    mo.observe(document.body,{childList:true});
  };
  // Preserve original, accessible text glyphs if the local icon font ever fails.
  if(document.fonts?.load)document.fonts.load('16px TLLIcons','\uf479').then(fonts=>{if(fonts.length)enhance()}).catch(()=>{});
})();
