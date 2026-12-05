/* Progressive image status: no JS required to see the original photograph. */
(()=>{
  const watch=img=>{
    const frame=img.closest('[data-portfolio-frame]');if(!frame)return;
    const status=document.createElement('span');status.className='tll-frame-status';status.setAttribute('aria-hidden','true');status.textContent='Loading photograph';frame.append(status);
    let fallback=false;
    const loaded=()=>{frame.classList.remove('is-loading','is-unavailable');frame.classList.add('is-loaded')};
    const failed=()=>{
      const original=img.dataset.originalSrc;
      if(!fallback&&original&&(img.hasAttribute('srcset')||img.getAttribute('src')!==original)){
        fallback=true;img.removeAttribute('srcset');img.removeAttribute('sizes');img.src=original;return;
      }
      frame.classList.remove('is-loading');frame.classList.add('is-unavailable');status.textContent='Photograph unavailable';
    };
    img.addEventListener('load',loaded);img.addEventListener('error',failed);
    if(img.complete&&img.naturalWidth)loaded();else{frame.classList.add('is-loading');if(img.complete&&img.getAttribute('src'))failed();}
  };
  document.querySelectorAll('img[data-portfolio-image]').forEach(watch);
  const box=document.querySelector('.lightbox'),image=box?.querySelector('.lightbox-image'),status=box?.querySelector('.tll-lightbox-state');
  if(box&&image&&status){
    const sync=()=>{if(box.hidden)return;box.classList.remove('is-unavailable');if(image.complete&&image.naturalWidth){box.classList.remove('is-loading');status.textContent=''}else{box.classList.add('is-loading');status.textContent='Loading photograph…'}};
    image.addEventListener('load',()=>{box.classList.remove('is-loading','is-unavailable');status.textContent=''});
    image.addEventListener('error',()=>{if(box.hidden)return;const original=box.querySelector('.tll-lightbox-original')?.href;if(original&&image.src!==original){image.src=original;return;}box.classList.remove('is-loading');box.classList.add('is-unavailable');status.textContent='Photograph unavailable. Try the original link.'});
    new MutationObserver(sync).observe(image,{attributes:true,attributeFilter:['src']});
    new MutationObserver(sync).observe(box,{attributes:true,attributeFilter:['hidden']});
  }
})();
