<?php
namespace Tests\Feature;

use App\Filament\Resources\{ProjectResource,PostResource,CaseStudyResource,PageResource,ServiceResource,PortfolioCategoryResource,FounderProfileResource,ExperienceOfferingResource,StudioVideoResource,InquiryResource,LegacyUrlResource};
use App\Models\{Project,Post,User};
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudioWorkspaceTest extends TestCase
{
    use RefreshDatabase;
    public function test_login_serves_new_theme_and_private_cache_policy(): void
    {
        $this->get('/admin/login')->assertOk()->assertHeader('X-TLL-CMS-Release',\App\Support\StudioRelease::VERSION)
            ->assertSee('tll-studio-compact-style')->assertSee(\App\Support\StudioRelease::VERSION);
        $response=$this->get('/admin/login');
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
    }
    public function test_article_creation_no_longer_requires_a_url(): void
    {
        $this->actingAs(User::create(['name'=>'Studio editor','email'=>'article-test@example.test','password'=>'test-password','is_admin'=>true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        \Livewire\Livewire::test(\App\Filament\Resources\PostResource\Pages\CreatePost::class)
            ->fillForm(['title'=>'A New Journal Story','category'=>'Interior Design','body'=>'A short test article.'])
            ->call('create')->assertHasNoFormErrors();
        $post=Post::where('slug','a-new-journal-story')->firstOrFail();
        $this->assertFalse($post->is_published);
        $post->update(['title'=>'A revised title']);
        $this->assertSame('a-new-journal-story',$post->fresh()->slug);
    }

    public function test_all_workspaces_and_dashboard_render_for_editors(): void
    {
        $this->seed();
        $this->actingAs(User::create(['name'=>'Studio editor','email'=>'workspace@example.test','password'=>'test-password','is_admin'=>true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->get('/admin')->assertOk()->assertSee('Common tasks')->assertSee('Recently updated projects')->assertSee('Open portfolio');
        foreach([ProjectResource::class,PostResource::class,CaseStudyResource::class,PageResource::class,ServiceResource::class,PortfolioCategoryResource::class,FounderProfileResource::class,ExperienceOfferingResource::class,StudioVideoResource::class,InquiryResource::class,LegacyUrlResource::class] as $resource){
            $this->get($resource::getUrl('index'))->assertOk();
        }
        $project=Project::firstOrFail();
        $this->get(ProjectResource::getUrl('edit',['record'=>$project]))->assertOk()->assertSee('Overview')->assertSee('Publishing')->assertSee('Advanced');
        $this->get(ProjectResource::getUrl('photos',['record'=>$project]))->assertOk()->assertSee('Gallery photographs')->assertSee('Add photos')->assertSee('Review imagery');
        $this->get(ProjectResource::getUrl('case-study',['record'=>$project]))->assertOk()->assertSee('Before and after')->assertSee('Results');
        foreach([PageResource::class,ServiceResource::class,PortfolioCategoryResource::class,FounderProfileResource::class,ExperienceOfferingResource::class,StudioVideoResource::class,LegacyUrlResource::class] as $resource) {
            $this->get($resource::getUrl('create'))->assertOk();
            $record=$resource::getModel()::first();
            if($record)$this->get($resource::getUrl('edit',['record'=>$record]))->assertOk();
        }
    }
}
