/* Saved gallery metadata and uploads are independent of Livewire/FilePond hydration. */
window.tllGallery=function(urls){return {
    items:[],cover:{},total:0,page:1,pages:1,version:'',maxBytes:0,ready:false,busy:false,uploading:false,queue:[],status:'Loading photo list…',showLinks:false,link:'',coverLink:'',
    apply(d){this.items=d.items;this.cover=d.cover;this.total=d.total;this.page=d.page;this.pages=d.pages;this.version=d.version;this.maxBytes=d.max_bytes;this.ready=true},
    error(code,d){
        if(code===413)return 'Hosting request limit rejected this photo. Retry with a smaller image.';
        if(code===419||code===401)return 'Session expired. Sign in again before retrying.';
        if(code===429)return 'Server is limiting requests. Retry this photo shortly.';
        if(code===403)return 'Your account or hosting security settings denied this request.';
        if(code===507)return 'The server could not write the photo. Check storage permissions or available space.';
        if(code>=500)return 'The server could not save the photo. Retry or contact support.';
        return d?.errors?Object.values(d.errors).flat().join(' '):d?.message||'Request failed. Please try again.';
    },
    async request(url,options={}){
        const r=await fetch(url,{credentials:'same-origin',...options,headers:{Accept:'application/json','X-CSRF-TOKEN':urls.csrf,...options.headers}});
        let d=null;try{d=await r.json()}catch{}
        if(!r.ok||!d)throw Object.assign(new Error(this.error(r.status,d)),{status:r.status});return d;
    },
    async load(page=1){if(this.busy||this.uploading)return;this.busy=true;try{this.apply(await this.request(urls.index+'?page='+page));this.status=''}catch(e){this.status=e.message}finally{this.busy=false}},
    async change(action,extra={}){
        if(!this.ready||this.busy||this.uploading)return false;this.busy=true;
        try{this.apply(await this.request(urls.change,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action,version:this.version,page:this.page,...extra})}));this.status='Changes saved.';return true}
        catch(e){this.status=e.message;if(e.status===409){try{this.apply(await this.request(urls.index+'?page='+this.page))}catch{}}return false}finally{this.busy=false}
    },
    remove(item){if(confirm('Remove photo '+(Number(item.id)+1)+' from the gallery? The original file is retained.'))this.change('remove',{index:Number(item.id)})},
    clearCover(){if(confirm('Clear the selected cover?'))this.change('clear-cover')},
    async addLink(){if(await this.change('link',{url:this.link}))this.link=''},
    async setCoverLink(){if(await this.change('cover-url',{url:this.coverLink}))this.coverLink=''},
    enqueue(files){
        if(!this.ready||this.busy)return;
        for(const file of Array.from(files||[]))this.queue.push({id:crypto.randomUUID(),file,state:'waiting',message:'Queued'});
        this.run();
    },
    clearDone(){this.queue=this.queue.filter(q=>q.state!=='done')},
    retry(q){q.state='waiting';q.message='Queued';this.run()},
    async prepare(file){
        if(!/\.(jpe?g|png|webp)$/i.test(file.name))throw new Error('Use JPG, PNG or WebP.');
        if(!this.maxBytes)throw new Error('Uploads are disabled by the current PHP limits.');
        const target=Math.min(2*1024*1024,Math.floor(this.maxBytes*.90));
        if(typeof createImageBitmap!=='function'){if(file.size<=this.maxBytes)return file;throw new Error('Use a smaller image or newer browser.')}
        let image;try{image=await createImageBitmap(file,{imageOrientation:'from-image'})}catch{if(file.size<=this.maxBytes)return file;throw new Error('Could not resize this image. Export a smaller JPG.')}
        try{
            if(file.size<=target&&Math.max(image.width,image.height)<=2560)return file;
            let limit=2560;
            for(let i=0;i<6;i++){
                const scale=Math.min(1,limit/Math.max(image.width,image.height));
                const canvas=document.createElement('canvas');canvas.width=Math.max(1,Math.round(image.width*scale));canvas.height=Math.max(1,Math.round(image.height*scale));
                canvas.getContext('2d').drawImage(image,0,0,canvas.width,canvas.height);
                const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/webp',i===0?.88:.78));
                canvas.width=1;canvas.height=1;
                if(blob&&blob.size<=target)return new File([blob],file.name.replace(/\.[^.]+$/,'')+'.'+(blob.type==='image/webp'?'webp':blob.type==='image/jpeg'?'jpg':'png'),{type:blob.type});
                limit=Math.round(limit*.72);
            }
            if(file.size<=this.maxBytes)return file;throw new Error('Too large for this host. Export a smaller JPG.');
        }finally{image.close()}
    },
    send(q,file){return new Promise((resolve,reject)=>{
        const xhr=new XMLHttpRequest();xhr.open('POST',urls.upload);xhr.timeout=180000;
        xhr.setRequestHeader('Accept','application/json');xhr.setRequestHeader('X-CSRF-TOKEN',urls.csrf);
        xhr.upload.onprogress=e=>{if(e.lengthComputable)q.message='Uploading '+Math.round(e.loaded/e.total*100)+'%'};
        xhr.onload=()=>{let d=null;try{d=JSON.parse(xhr.responseText)}catch{}if(xhr.status>=200&&xhr.status<300&&d?.items)resolve(d);else reject(new Error(this.error(xhr.status,d)))};
        xhr.onerror=()=>reject(new Error('Connection interrupted. Retry this photo.'));xhr.ontimeout=()=>reject(new Error('Upload timed out. Retry this photo.'));
        const form=new FormData();form.append('photo',file);form.append('upload_id',q.id);xhr.send(form);
    })},
    async run(){
        if(this.uploading)return;this.uploading=true;
        try{
            let q,lastSnapshot=null;while((q=this.queue.find(x=>x.state==='waiting'))){
                q.state='active';q.message='Preparing image…';
                try{const file=await this.prepare(q.file);q.message='Uploading…';lastSnapshot=await this.send(q,file);q.state='done';q.message='Saved'}
                catch(e){q.state='failed';q.message=e.message||'Upload failed';}
            }
            if(lastSnapshot)this.apply(lastSnapshot);
            const failed=this.queue.filter(q=>q.state==='failed').length;this.status=failed?failed+' photo(s) need attention. Other uploads are saved.':'All selected photos saved.';
        }finally{this.uploading=false}
    }
}};
