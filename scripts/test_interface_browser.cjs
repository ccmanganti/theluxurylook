/* Chromium smoke/regression tests for the actual generated pages, not just HTML source.
   Use the Chrome binary installed on the GitHub-hosted runner and a local static server. */
const {chromium}=require('playwright-core');
const assert=require('node:assert/strict');
const http=require('node:http');
const fs=require('node:fs');
const path=require('node:path');
const root=path.resolve(__dirname,'../preview-dist');
const prefix='/theluxurylook/';
const types={'.html':'text/html; charset=utf-8','.css':'text/css; charset=utf-8','.js':'text/javascript; charset=utf-8','.woff2':'font/woff2','.png':'image/png','.jpg':'image/jpeg','.jpeg':'image/jpeg','.webp':'image/webp','.svg':'image/svg+xml','.mp4':'video/mp4'};
const server=http.createServer((req,res)=>{
  const url=new URL(req.url,'http://localhost');
  if(!url.pathname.startsWith(prefix)){res.writeHead(404).end();return}
  let file=path.resolve(root,decodeURIComponent(url.pathname.slice(prefix.length)));
  if(file!==root&&!file.startsWith(root+path.sep)){res.writeHead(403).end();return}
  if(fs.existsSync(file)&&fs.statSync(file).isDirectory())file=path.join(file,'index.html');
  if(!fs.existsSync(file)||!fs.statSync(file).isFile()){res.writeHead(404).end();return}
  res.setHeader('Content-Type',types[path.extname(file)]||'application/octet-stream');
  fs.createReadStream(file).pipe(res);
});
(async()=>{
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
  const base='http://127.0.0.1:'+server.address().port+prefix;
  const browser=await chromium.launch({executablePath:process.env.CHROME_PATH||undefined,headless:true,args:['--no-sandbox','--disable-dev-shm-usage']});
  const context=await browser.newContext({viewport:{width:1584,height:900},reducedMotion:'reduce'});
  const errors=[];
  // Isolate local UI and the self-hosted icon font. Third-party imagery/video is not needed for these interaction checks.
  await context.route('**/*',route=>route.request().url().startsWith(base)?route.continue():route.abort());
  const page=await context.newPage();page.on('pageerror',err=>{errors.push(err.message);console.error('Browser page error:',err.message)});
  const go=async(route)=>{await page.goto(base+route,{waitUntil:'domcontentloaded'});await page.locator('html.tll-icons-ready').waitFor({state:'attached',timeout:10000})};
  const visible=async s=>page.locator(s).isVisible();
  const desktop=async width=>{
    await page.setViewportSize({width,height:900});await go('design/');
    assert.equal(await visible('.x-menu-toggle'),false,'desktop toggle visible at '+width);
    assert.equal(await visible('#primary-nav'),true,'desktop nav hidden at '+width);
    assert.equal(await page.locator('.x-nav-cta .tll-icon').getAttribute('data-icon'),'chat-dots');
    await page.locator('.x-more summary').click();assert.equal(await page.locator('.x-more').getAttribute('open'),'');
    await page.keyboard.press('Escape');assert.equal(await page.locator('.x-more').getAttribute('open'),null);
  };
  await desktop(1584);await desktop(1366);await desktop(1280);await desktop(1200);
  for(const width of [1199,1024,768,390,320]){
    await page.setViewportSize({width,height:800});await go('design/');
    assert.equal(await visible('.x-menu-toggle'),true,'compact menu hidden at '+width);
    assert.equal(await visible('#primary-nav'),false,'compact nav open on load at '+width);
    await page.locator('.x-menu-toggle').click();assert.equal(await visible('#primary-nav'),true);
    assert.equal(await page.locator('.x-menu-toggle').getAttribute('aria-expanded'),'true');
    await page.keyboard.press('Escape');assert.equal(await visible('#primary-nav'),false);
    assert.equal(await page.locator('.x-menu-toggle').getAttribute('aria-expanded'),'false');
    if(width<=390)assert.equal(await visible('.x-mobile-inquiry'),true);
  }
  await page.setViewportSize({width:390,height:844});await go('portfolio/');
  const uniform=async selector=>{
    const bounds=await page.locator(selector).evaluateAll(nodes=>nodes.filter(n=>n.getBoundingClientRect().width>0).slice(0,12).map(n=>{const r=n.getBoundingClientRect();return {w:r.width,h:r.height}}));
    assert(bounds.length>1,'expected multiple photo frames');
    for(const r of bounds)assert(Math.abs(r.w/r.h-4/3)<.025,'nonuniform photo aspect: '+JSON.stringify(r));
    assert(Math.max(...bounds.map(r=>r.h))-Math.min(...bounds.map(r=>r.h))<2,'unequal heights');
  };
  await uniform('.tll-portfolio-grid .x-project-media');
  await page.setViewportSize({width:1440,height:900});
  await uniform('.tll-portfolio-grid .x-project-media');
  assert.equal(await page.locator('.tll-portfolio-grid').evaluate(el=>getComputedStyle(el).gridTemplateColumns.split(' ').length),3);
  await page.setViewportSize({width:390,height:844});
  const input=page.locator('[data-portfolio-search]');
  const status=page.locator('.tll-filter-status [role=status]');
  assert.equal(await status.textContent(),'54 projects found');
  await input.fill('zzzznonexistent');assert.equal(await status.textContent(),'0 projects found');
  await page.locator('.tll-filter-reset').click();assert.equal(await status.textContent(),'54 projects found');
  await page.locator('[data-portfolio-filter="interior-design-projects"]').click();
  const count=await page.locator('.x-mosaic-cell[data-project-wrapper]:not([hidden])').count();
  assert(count>0&&count<54);
  assert.equal(await status.textContent(),count+(count===1?' project found':' projects found'));
  await page.locator('.tll-filter-reset').click();assert.equal(await status.textContent(),'54 projects found');
  await go('blog/');assert.equal(await page.locator('.tll-filter-status [role=status]').textContent(),'15 stories found');
  const checkImages=async(p,selector)=>{
    const images=p.locator(selector);const count=await images.count();assert(count>0,'no Journal images');
    for(let i=0;i<count;i++){
      const image=images.nth(i);await image.scrollIntoViewIfNeeded();
      await image.evaluate(el=>{el.loading='eager'});
      await image.evaluate(el=>el.decode());
      const state=await image.evaluate(el=>({width:el.naturalWidth,height:el.naturalHeight,display:getComputedStyle(el).display,visibility:getComputedStyle(el).visibility,opacity:getComputedStyle(el).opacity,url:el.currentSrc||el.src}));
      assert(state.width>0&&state.height>0&&state.display!=='none'&&state.visibility==='visible'&&Number(state.opacity)>0,'blank image '+JSON.stringify(state));
      assert(state.url.startsWith(base+'media/'),'Journal image still depends on external host: '+state.url);
    }
    return count;
  };
  assert.equal(await checkImages(page,'img[data-journal-image]'),16);
  // Deliberately fail a cover and ensure the already-hosted fallback decodes.
  const broken=page.locator('.journal-entry-image img').first();
  await broken.evaluate(el=>{el.src='/theluxurylook/media/journal/intentional-test-missing.webp'});
  await broken.evaluate(el=>new Promise((resolve,reject)=>{
    const stop=Date.now()+5000;const poll=()=>{if(el.dataset.fallbackApplied==='true'&&el.complete&&el.naturalWidth>0)return resolve();if(Date.now()>stop)return reject(new Error('Journal fallback did not load'));setTimeout(poll,50)};poll();
  }));
  assert.match(await broken.getAttribute('src'),/atelier-motion-poster\.jpg$/);
  console.log('PASS: all 15 Journal cards and index hero decode locally; broken-image recovery verified.');
  await page.locator('[data-journal-search-input]').fill('zzzznonexistent');assert.equal(await page.locator('.tll-filter-status [role=status]').textContent(),'0 stories found');
  await page.locator('.tll-filter-reset').click();assert.equal(await page.locator('.tll-filter-status [role=status]').textContent(),'15 stories found');
  await go('services/interior-design/');
  const faq=page.locator('.tll-service-faq details').first();await faq.locator('summary').click();assert.equal(await faq.getAttribute('open'),'');
  await faq.locator('summary .tll-icon[data-icon="dash-lg"]').waitFor({state:'attached'});
  await faq.locator('summary').click();assert.equal(await faq.getAttribute('open'),null);
  assert.equal(await page.locator('main .x-pill').first().locator('.tll-icon').getAttribute('data-icon'),'chat-dots');
  await go('portfolios/petersen-residence/');
  await uniform('.tll-gallery-grid>.x-gallery-photo');
  await page.setViewportSize({width:1440,height:900});
  await uniform('.tll-gallery-grid>.x-gallery-photo');
  assert.equal(await page.locator('.tll-gallery-grid').evaluate(el=>getComputedStyle(el).gridTemplateColumns.split(' ').length),3);
  // A delayed local response keeps the placeholder visible without moving the tile.
  const frame=page.locator('.tll-gallery-grid [data-portfolio-frame]').first();
  const img=frame.locator('img');
  const before=await frame.boundingBox();
  await page.route('**/media/portfolio-loading-test.webp',async route=>{await new Promise(r=>setTimeout(r,800));await route.fulfill({path:path.join(root,'media/atelier-motion-poster.jpg'),contentType:'image/jpeg'})});
  // Revisit with a delayed original photo by replacing the response during navigation.
  await page.evaluate(()=>{
    const image=document.querySelector('.tll-gallery-grid img[data-portfolio-image]');
    image.removeAttribute('srcset');image.removeAttribute('sizes');image.src='/theluxurylook/media/portfolio-loading-test.webp';
  });
  await img.evaluate(el=>el.decode());
  const after=await frame.boundingBox();assert(Math.abs(before.height-after.height)<1,'image load changed tile geometry');
  await page.setViewportSize({width:390,height:844});
  await page.locator('[data-gallery-image]').first().click();
  assert.equal(await visible('.lightbox'),true);
  assert.match(await page.locator('.lightbox-count').textContent(),/^1\s*\//);
  await page.keyboard.press('ArrowRight');assert.match(await page.locator('.lightbox-count').textContent(),/^2\s*\//);
  await page.evaluate(()=>{
    const image=document.querySelector('.lightbox-image');
    const start=new Event('touchstart',{bubbles:true});Object.defineProperty(start,'touches',{value:[{clientX:250,clientY:100}]});image.dispatchEvent(start);
    const end=new Event('touchend',{bubbles:true});Object.defineProperty(end,'changedTouches',{value:[{clientX:110,clientY:104}]});image.dispatchEvent(end);
  });
  assert.match(await page.locator('.lightbox-count').textContent(),/^3\s*\//);
  await page.keyboard.press('Escape');assert.equal(await visible('.lightbox'),false);
  assert.equal(await page.locator('.tll-icon[data-icon="arrows-fullscreen"]').count()>0,true);
  for(const route of ['','design/','services/','services/interior-design/','portfolio/','blog/','contact/','education/','buying-trips/']){
    await go(route);
    assert.equal(await page.locator('svg').count(),0,'unexpected SVG on '+route);
    // Allow up to one pixel for subpixel layout rounding.
    const dims=await page.evaluate(()=>({scroll:document.documentElement.scrollWidth,viewport:document.documentElement.clientWidth}));
    assert(dims.scroll<=dims.viewport+1,'horizontal overflow on '+route+': '+JSON.stringify(dims));
  }
  // Every generated route, not only a representative sample. Check both navigation
  // modes after fonts/JS load, and the actual mobile scroll width.
  const walk=dir=>fs.readdirSync(dir,{withFileTypes:true}).flatMap(e=>e.isDirectory()?walk(path.join(dir,e.name)):e.name.endsWith('.html')?[path.join(dir,e.name)]:[]);
  const routes=walk(root).map(f=>path.relative(root,f).split(path.sep).join('/')).map(f=>f==='index.html'?'':f.replace(/\/index\.html$/,'/'));
  const problems=[];let cursor=0;
  const checkRoute=async p=>{
    while(cursor<routes.length){
      const route=routes[cursor++];
      try{
        await p.setViewportSize({width:1280,height:900});
        await p.goto(base+route,{waitUntil:'domcontentloaded',timeout:20000});
        await p.locator('html.tll-icons-ready').waitFor({state:'attached',timeout:10000});
        assert.equal(await p.locator('.x-menu-toggle').isVisible(),false,'desktop hamburger');
        assert.equal(await p.locator('#primary-nav').isVisible(),true,'desktop navigation');
        assert.equal(await p.locator('.x-header').count(),1,'shared header');
        assert.equal(await p.locator('.x-footer').count(),1,'shared footer');
        await p.setViewportSize({width:390,height:844});
        if(route.startsWith('blog/')&&route!=='blog/'&&await p.locator('.journal-article-hero img[data-journal-image]').count())await checkImages(p,'.journal-article-hero img[data-journal-image]');
        assert.equal(await p.locator('.x-menu-toggle').isVisible(),true,'mobile hamburger');
        assert.equal(await p.locator('#primary-nav').isVisible(),false,'mobile navigation default');
        const dims=await p.evaluate(()=>({scroll:document.documentElement.scrollWidth,viewport:document.documentElement.clientWidth}));
        assert(dims.scroll<=dims.viewport+1,'horizontal overflow '+JSON.stringify(dims));
        await p.locator('.x-menu-toggle').click({timeout:2500});
        assert.equal(await p.locator('#primary-nav').isVisible(),true,'mobile navigation open');
      }catch(err){problems.push((route||'/')+': '+err.message.slice(0,320))}
    }
    await p.close();
  };
  const workers=await Promise.all(Array.from({length:5},()=>context.newPage()));
  workers.forEach(p=>p.on('pageerror',err=>errors.push(err.message)));
  await Promise.all(workers.map(checkRoute));
  assert.deepEqual(problems,[],'all-route responsive checks');
  console.log('PASS: '+routes.length+' generated pages validated in Chromium at 1280px and 390px; shared shell, mutually exclusive menus and mobile overflow.');
  assert.deepEqual(errors,[],'browser errors');
  console.log('PASS: real Chromium desktop/compact menu, contextual icons, portfolio and journal filters, FAQ toggles, gallery keyboard/swipe and mobile overflow checks.');
  await context.close();await browser.close();
})().catch(e=>{console.error(e);process.exitCode=1}).finally(()=>{server.close();setTimeout(()=>process.exit(process.exitCode||0),1000).unref()});
