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
  await desktop(1584);await desktop(1366);await desktop(1301);
  for(const width of [1280,768,390,320]){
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
  await page.locator('[data-journal-search-input]').fill('zzzznonexistent');assert.equal(await page.locator('.tll-filter-status [role=status]').textContent(),'0 stories found');
  await page.locator('.tll-filter-reset').click();assert.equal(await page.locator('.tll-filter-status [role=status]').textContent(),'15 stories found');
  await go('services/interior-design/');
  const faq=page.locator('.tll-service-faq details').first();await faq.locator('summary').click();assert.equal(await faq.getAttribute('open'),'');
  await faq.locator('summary .tll-icon[data-icon="dash-lg"]').waitFor({state:'attached'});
  await faq.locator('summary').click();assert.equal(await faq.getAttribute('open'),null);
  assert.equal(await page.locator('main .x-pill').first().locator('.tll-icon').getAttribute('data-icon'),'chat-dots');
  await go('portfolios/petersen-residence/');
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
  assert.deepEqual(errors,[],'browser errors');
  console.log('PASS: real Chromium desktop/compact menu, contextual icons, portfolio and journal filters, FAQ toggles, gallery keyboard/swipe and mobile overflow checks.');
  await context.close();await browser.close();
})().catch(e=>{console.error(e);process.exitCode=1}).finally(()=>{server.close();setTimeout(()=>process.exit(process.exitCode||0),1000).unref()});
