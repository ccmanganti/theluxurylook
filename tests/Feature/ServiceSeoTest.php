<?php
namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class ServiceSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('site.launch_ready', false);
        Config::set('site.index_new_pages', false);
        $this->seed();
    }

    public function test_all_six_services_render_their_editorial_copy_and_metadata(): void
    {
        $this->assertSame(6, Service::count());
        foreach (Service::all() as $service) {
            $response = $this->get('/services/'.$service->slug);
            $response->assertOk()
                ->assertSee($service->meta_title)
                ->assertSee('Frequently asked questions')
                ->assertSee('id="service-faq"', false)
                ->assertSee('noindex,nofollow,noarchive')
                ->assertSee('"@type":"Service"', false);
            $this->assertSame(1, preg_match_all('/<h1(?:\\s|>)/i', $response->getContent()));
        }
    }

    public function test_sitemap_only_includes_approved_service_pages_after_launch(): void
    {
        $approved = Service::where('slug','interior-design')->firstOrFail();
        $blocked = Service::where('slug','interior-styling')->firstOrFail();
        $approved->update(['content_verified'=>true,'seo_noindex'=>false,'is_published'=>true]);
        $blocked->update(['content_verified'=>true,'seo_noindex'=>true,'is_published'=>true]);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/services/interior-design');
        Config::set('site.launch_ready', true);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/services/interior-design');
        Config::set('site.index_new_pages', true);
        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('/services/interior-design')
            ->assertDontSee('/services/interior-styling')
            ->assertDontSee('/services/airbnb-staging');
    }

    public function test_reseeding_does_not_replace_studio_edited_service_copy(): void
    {
        $service = Service::where('slug','interior-design')->firstOrFail();
        $service->update(['body'=>'A studio-approved custom editorial.','meta_title'=>'Custom editorial title']);
        $this->seed();
        $this->assertSame('A studio-approved custom editorial.', $service->fresh()->body);
        $this->assertSame('Custom editorial title', $service->fresh()->meta_title);
    }
}
