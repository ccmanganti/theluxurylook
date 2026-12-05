const {chromium}=require('playwright-core');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const base='http://127.0.0.1:8000';
fs.mkdirSync('studio-screenshots',{recursive:true});
(async()=>{
  const browser=await chromium.launch({executablePath:process.env.CHROME_PATH,headless:true,args:['--no-sandbox','--disable-dev-shm-usage']});
  const context=await browser.newContext({viewport:{width:1440,height:950},reducedMotion:'reduce'});
  await context.route('**/*',route=>route.request().url().startsWith(base)?route.continue():route.abort());
  const page=await context.newPage();
  const errors=[];
  page.on('pageerror',e=>errors.push(e.message));
  const screenshot=async name=>{await page.screenshot({path:'studio-screenshots/'+name+'.png',fullPage:true,animations:'disabled'})};
  const noOverflow=async name=>{
    const size=await page.evaluate(()=>({width:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth}));
    assert(size.scroll<=size.width+2,name+' has document horizontal overflow: '+JSON.stringify(size));
  };
  try{
    const login=await page.goto(base+'/admin/login',{waitUntil:'networkidle'});
    assert.equal(login.headers()['x-tll-cms-release'],'studio-portfolio-20261205-r1');
    assert.match(login.headers()['cache-control'],/no-store/);
    assert.equal(await page.locator('meta[name="tll-cms-release"]').getAttribute('content'),'studio-portfolio-20261205-r1');
    assert.equal(await page.locator('#tll-studio-compact-style').count(),1);
    await page.locator('input[type=email]').fill('browser-editor@example.test');
    await page.locator('input[type=password]').fill('ci-only-studio-password');
    await page.locator('form button[type=submit]').click();
    await page.getByRole('heading',{name:'What would you like to work on?'}).waitFor();
    const desktopStyle=await page.locator('.tll-studio-tasks').evaluate(el=>({display:getComputedStyle(el).display,columns:getComputedStyle(el).gridTemplateColumns.split(' ').length}));
    assert.deepEqual(desktopStyle,{display:'grid',columns:3},'custom desktop dashboard CSS did not apply');
    await noOverflow('Desktop dashboard');await screenshot('01-dashboard-desktop');
    await page.getByRole('link',{name:'Open portfolio',exact:true}).click();
    await page.locator('table tbody tr').first().waitFor();
    await noOverflow('Desktop project list');await screenshot('02-projects-desktop');
    const gallery=page.locator('a[href$="/photos"]').first();
    const galleryPath=await gallery.getAttribute('href');
    await gallery.click();
    await page.getByText('Gallery photographs',{exact:true}).waitFor();
    await noOverflow('Desktop gallery');await screenshot('03-gallery-desktop');
    await page.getByRole('button',{name:'Add photos',exact:true}).waitFor();
    await page.waitForFunction(()=>!document.querySelector('.tll-gallery-drop button').disabled);
    const png=Buffer.from(await page.evaluate(()=>{const c=document.createElement('canvas');c.width=160;c.height=100;const x=c.getContext('2d');x.fillStyle='#c0aa85';x.fillRect(0,0,c.width,c.height);return c.toDataURL('image/png').split(',')[1]}),'base64');
    // Fail all thumbnail requests before uploads to exercise independent controls.
    await page.route('**/admin/project-media/*/thumb/**',r=>r.abort());
    // Simulate a proxy with a smaller request ceiling than PHP reports.
    const noisy=Buffer.from(await page.evaluate(()=>{
        const c=document.createElement('canvas');c.width=800;c.height=600;
        const ctx=c.getContext('2d');const data=ctx.createImageData(c.width,c.height);
        let seed=123456789;
        for(let i=0;i<data.data.length;i+=4){
            for(let j=0;j<3;j++){seed=(Math.imul(seed,1664525)+1013904223)>>>0;data.data[i+j]=seed>>>24;}
            data.data[i+3]=255;
        }
        ctx.putImageData(data,0,0);return c.toDataURL('image/png').split(',')[1];
    }),'base64');
    assert(noisy.length>65536);
    const uploadSizes=[];
    await page.route('**/admin/project-media/*/upload',async route=>{
        uploadSizes.push(route.request().postDataBuffer()?.length||0);
        if(uploadSizes.length===1)await route.fulfill({status:413,contentType:'application/json',body:'{}'});
        else await route.continue();
    });
    await page.locator('.tll-gallery-drop input[type=file]').setInputFiles(Array.from({length:12},(_,i)=>({name:'photo-'+i+'.png',mimeType:'image/png',buffer:i===0?noisy:png})));
    await page.getByText('All selected photos saved.',{exact:true}).waitFor({timeout:90000});
    await page.getByText('12 of 12 uploaded',{exact:true}).waitFor();
    assert.equal(uploadSizes.length,13,'Expected exactly one automatic retry');
    assert(uploadSizes[1]<uploadSizes[0],'Retry must send a smaller web copy');
    page.on('dialog',dialog=>dialog.accept());
    await page.getByRole('button',{name:'Remove',exact:true}).first().click();
    await page.getByText('Changes saved.',{exact:true}).waitFor();
    assert(await page.getByRole('button',{name:'Add photos',exact:true}).isEnabled());
    await screenshot('04-gallery-uploaded');
    await page.setViewportSize({width:390,height:844});
    await page.goto(base+'/admin',{waitUntil:'networkidle'});
    await page.getByRole('heading',{name:'What would you like to work on?'}).waitFor();
    const mobileStyle=await page.locator('.tll-studio-tasks').evaluate(el=>({display:getComputedStyle(el).display,columns:getComputedStyle(el).gridTemplateColumns.split(' ').length}));
    assert.deepEqual(mobileStyle,{display:'grid',columns:1},'custom mobile dashboard CSS did not apply');
    await noOverflow('Mobile dashboard');await screenshot('05-dashboard-mobile');
    await page.goto(new URL(galleryPath,base).href,{waitUntil:'networkidle'});
    await page.getByText('Gallery photographs',{exact:true}).waitFor();
    await page.waitForFunction(()=>!document.querySelector('.tll-gallery-drop button').disabled);
    await noOverflow('Mobile gallery');await screenshot('06-gallery-mobile');
    assert.deepEqual(errors,[],'Unexpected browser JavaScript errors');
    console.log('PASS: authenticated dashboard, portfolio list, gallery/cover tab switching and mobile layout.');
  }catch(e){await screenshot('failure');throw e}
  finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
