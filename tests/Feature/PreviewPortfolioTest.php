<?php
namespace Tests\Feature;
use App\Models\{PortfolioCategory,Project,Service};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class PreviewPortfolioTest extends TestCase {
 use RefreshDatabase;
 protected function setUp():void {parent::setUp(); Config::set('site.launch_ready',false);$this->seed();}
 public function test_all_54_projects_get_unique_cms_editable_working_titles():void {
  $this->assertSame(54,Project::count());
  $this->assertSame(54,Project::whereNotNull('preview_title')->distinct('preview_title')->count('preview_title'));
  $p=Project::where('slug','mockingbird-paradise-valley')->firstOrFail();
  $this->assertSame('The Veranda Estate',$p->display_title);
  $this->assertSame('Mockingbird Paradise Valley',$p->title);
  $this->assertSame('mockingbird-paradise-valley',$p->slug);
  $p->preview_title='The Sample Archive House';$p->save();
  $this->get('/portfolios/mockingbird-paradise-valley')->assertOk()->assertSee('The Sample Archive House');
  Config::set('site.launch_ready',true);
  $this->assertSame('Mockingbird Paradise Valley',$p->fresh()->display_title);
 }
 public function test_archive_legacy_routes_and_new_design_hierarchy():void {
  $this->get('/portfolio')->assertOk()->assertSee('The Veranda Estate');
  $this->get('/portfolio/corporate-brandding-projects-the-luxury-look')->assertOk()->assertSee('Corporate Branding');
  foreach(['/design','/builders-and-agents','/collection','/curated-circle'] as $url)
   $this->get($url)->assertOk()->assertSee('noindex,nofollow,noarchive');
 }
 public function test_project_gallery_is_editable_and_result_metrics_are_guarded():void {
  $p=Project::where('slug','mockingbird-paradise-valley')->firstOrFail();
  $this->assertCount(8,$p->gallery_items);
  $this->get('/portfolios/mockingbird-paradise-valley')->assertOk()->assertSee('Imagery offers design inspiration.');
  $p->metrics=[['label'=>'Days on market','value'=>'11','source'=>'Not yet verified']];
  $p->result_statement='Example result pending approval';$p->save();
  $this->get('/portfolios/mockingbird-paradise-valley')->assertDontSee('Days on market');
  $p->gallery=[['url'=>'https://example.com/approved-image.jpg','alt'=>'Approved']];$p->save();
  $this->assertCount(1,$p->fresh()->gallery_items);
 }
 public function test_preview_images_and_working_titles_are_removed_in_live_mode():void {
  $p=Project::where('slug','mockingbird-paradise-valley')->firstOrFail();
  $category=PortfolioCategory::where('slug','home-staging-projects-the-luxury-look')->firstOrFail();
  $service=Service::where('slug','luxury-residential-staging')->firstOrFail();
  $this->assertNotEmpty($p->preview_gallery);
  Config::set('site.launch_ready',true);
  $this->assertSame($p->cover_image,$p->fresh()->hero_url);
  $this->assertSame([],$p->fresh()->gallery_items);
  $this->assertSame('Mockingbird Paradise Valley',$p->fresh()->display_title);
  $this->assertSame($category->hero_image,$category->fresh()->hero_url);
  $this->assertSame($service->cover_image,$service->fresh()->hero_url);
 }
 public function test_portfolio_uses_uniform_layout_and_cms_cover_with_responsive_media():void {
  \Illuminate\Support\Facades\Storage::fake('public');
  $p=Project::where('slug','mockingbird-paradise-valley')->firstOrFail();
  $photo=\Illuminate\Http\UploadedFile::fake()->image('cover.jpg',1200,800);
  $path=\Illuminate\Support\Facades\Storage::disk('public')->putFile('projects/covers',$photo);
  $p->update(['cover_upload'=>$path,'gallery'=>[['upload'=>$path,'alt'=>'Custom gallery photo']]]);
  $this->get('/portfolio')->assertOk()->assertSee('tll-portfolio-grid')->assertSee('THE FEATURED PROJECT')->assertSee('data-portfolio-image',false);
  $this->get('/portfolios/'.$p->slug)->assertOk()->assertSee('tll-gallery-grid')->assertSee('Custom gallery photo')->assertSee('srcset=',false)->assertSee('Open original');
  $source=\App\Support\PortfolioImage::sources($p->fresh()->hero_url,480);
  $this->assertStringContainsString('signature=',$source['src']);
  $response=$this->get($source['src'])->assertOk()->assertHeader('Content-Type','image/webp');
  $size=getimagesize($response->baseResponse->getFile()->getPathname());
  $this->assertSame(480,$size[0]);$this->assertSame(320,$size[1]);
  $this->get(preg_replace('/signature=[^&]+/','signature=invalid',$source['src']))->assertForbidden();
  $this->assertTrue(\Illuminate\Support\Facades\Storage::disk('public')->exists($path));
  $p->update(['cover_upload'=>null,'cover_image'=>'https://example.com/editor-selected.jpg','preview_cover_image'=>'https://example.com/old-review.jpg']);
  $this->assertSame('https://example.com/editor-selected.jpg',$p->fresh()->hero_url);
 }
 public function test_original_url_inventory_and_staging_indexing_guards():void {
  $this->get('/portfolio')->assertOk()->assertSee('noindex,nofollow,noarchive')->assertDontSee('PRIVATE DESIGN REVIEW');
 }
}
