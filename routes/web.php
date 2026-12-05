<?php
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// Dedicated same-origin photo manager. Every request checks administrator access.
Route::prefix('/admin/project-media/{project}')->group(function(){
    Route::get('/',[\App\Http\Controllers\ProjectGalleryController::class,'index'])->name('cms.gallery.index');
    Route::post('/upload',[\App\Http\Controllers\ProjectGalleryController::class,'upload'])->name('cms.gallery.upload');
    Route::post('/change',[\App\Http\Controllers\ProjectGalleryController::class,'change'])->name('cms.gallery.change');
    Route::get('/thumb/{photo}',[\App\Http\Controllers\ProjectGalleryController::class,'thumb'])->where('photo','[a-f0-9]{64}')->name('cms.gallery.thumb');
});
// Private, noindex previews of saved CMS content, including drafts.
Route::get('/admin/content-preview/projects/{project}',[SiteController::class,'previewProject'])->name('cms.preview.project');
Route::get('/admin/content-preview/articles/{post}',[SiteController::class,'previewPost'])->name('cms.preview.post');
Route::get('/', [SiteController::class,'home'])->name('home');
Route::get('/robots.txt',[SiteController::class,'robots']);
Route::get('/sitemap.xml',[SiteController::class,'sitemap']);
Route::get('/design', [SiteController::class, 'design'])->name('design');
Route::get('/home-staging', [SiteController::class, 'homeStaging'])->name('staging');
Route::get('/builders-and-agents', [SiteController::class, 'builders'])->name('builders');
Route::get('/collection', [SiteController::class, 'collection'])->name('collection');
Route::get('/curated-circle', [SiteController::class, 'circle'])->name('circle');
Route::get('/buying-trips',[SiteController::class,'buyingTrips'])->name('buying');
Route::get('/buying-trips/dallas-market',[SiteController::class,'dallas'])->name('buying.dallas');
Route::get('/buying-trips/{slug}',fn(string $slug)=>app(SiteController::class)->offering('buying-trip',$slug))->where('slug','[a-z0-9-]+')->name('buying.offer');
Route::get('/dallas-market',[SiteController::class,'dallas'])->name('dallas');
Route::get('/dallas-market/{slug}',fn(string $slug)=>app(SiteController::class)->offering('dallas',$slug))->where('slug','[a-z0-9-]+')->name('dallas.show');
Route::get('/education',[SiteController::class,'education'])->name('education');
Route::get('/education/{slug}',fn(string $slug)=>app(SiteController::class)->offering('education',$slug))->where('slug','[a-z0-9-]+')->name('education.show');
Route::get('/services',[SiteController::class,'services'])->name('services');
Route::get('/services/{slug}',[SiteController::class,'service'])->where('slug','[a-z0-9-]+')->name('service.show');
Route::get('/media/portfolio-image/{key}/{width}',\App\Http\Controllers\PortfolioImageController::class)
    ->where(['key'=>'[A-Za-z0-9_-]+','width'=>'480|960|1600'])->name('portfolio.image');
Route::get('/portfolio',[SiteController::class,'portfolioIndex'])->name('portfolio.index');
Route::get('/portfolio/{slug}',[SiteController::class,'category'])->where('slug','[a-z0-9-]+')->name('category.show');
Route::get('/portfolios/{slug}',[SiteController::class,'project'])->where('slug','[a-z0-9-]+')->name('project.show');
Route::get('/blog',[SiteController::class,'blog'])->name('blog');
Route::get('/blog/{slug}',[SiteController::class,'post'])->where('slug','[a-z0-9-]+')->name('post.show');
Route::get('/contact',[SiteController::class,'contact'])->name('contact');
Route::post('/contact',[SiteController::class,'submitContact'])->middleware('throttle:5,1')->name('contact.submit');
Route::get('/search',[SiteController::class,'search'])->name('search');
Route::get('/{path}',[SiteController::class,'page'])->where('path','about|the-studio|awards|business-planning-workshops|digital-products|yacht-interior-design-outfitting|the-luxury-look-business-planning-workshop');
Route::get('/{path}',[SiteController::class,'special'])->where('path','checkout|paypal-checkout|order-confirmation');
Route::fallback([SiteController::class,'fallback']);
