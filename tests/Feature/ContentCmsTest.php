<?php
namespace Tests\Feature;
use App\Filament\Resources\{CaseStudyResource,PostResource,ProjectResource};
use App\Filament\Resources\ProjectResource\Pages\EditProjectCaseStudy;
use App\Models\{Post,Project,User};
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Config,Storage};
use Livewire\Livewire;
use Tests\TestCase;

class ContentCmsTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void {parent::setUp();Config::set('site.launch_ready',false);$this->seed();}
    private function admin(): User {return User::create(['name'=>'Studio Editor','email'=>'studio-test@example.test','password'=>'test-only-password','is_admin'=>true]);}

    public function test_admin_can_open_content_workspaces(): void
    {
        $admin=$this->admin();$project=Project::firstOrFail();$post=Post::firstOrFail();
        $this->actingAs($admin);Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->get('/admin')->assertOk();
        $this->get(ProjectResource::getUrl('index'))->assertOk()->assertSee('Portfolio projects');
        $this->get(ProjectResource::getUrl('create'))->assertOk()->assertSee('Project information');
        $this->get(ProjectResource::getUrl('edit',['record'=>$project]))->assertOk()->assertSee('Project information');
        $this->get(ProjectResource::getUrl('photos',['record'=>$project]))->assertOk()->assertSee('Gallery photographs');
        $this->get(ProjectResource::getUrl('case-study',['record'=>$project]))->assertOk()->assertSee('Before and after');
        $this->get(CaseStudyResource::getUrl('index'))->assertOk()->assertSee('Case studies');
        $this->get(PostResource::getUrl('index'))->assertOk()->assertSee('Journal articles');
        $this->get(PostResource::getUrl('create'))->assertOk()->assertSee('Write article');
        $this->get(PostResource::getUrl('edit',['record'=>$post]))->assertOk()->assertSee('Cover photo');
    }
    public function test_drafts_are_hidden_but_admin_can_preview_saved_content(): void
    {
        $project=Project::firstOrFail();$post=Post::firstOrFail();
        $project->update(['is_published'=>false]);$post->update(['is_published'=>false]);
        $this->get(route('project.show',$project->slug))->assertNotFound();
        $this->get(route('post.show',$post->slug))->assertNotFound();
        $this->get(route('cms.preview.project',$project))->assertForbidden();
        $this->get(route('cms.preview.post',$post))->assertForbidden();
        $user=User::create(['name'=>'Visitor','email'=>'visitor@example.test','password'=>'test-only-password','is_admin'=>false]);
        $this->actingAs($user)->get(route('cms.preview.project',$project))->assertForbidden();
        $this->actingAs($this->admin())->get(route('cms.preview.project',$project))->assertOk()->assertHeader('X-Robots-Tag','noindex, nofollow, noarchive');
        $this->get(route('cms.preview.post',$post))->assertOk()->assertHeader('X-Robots-Tag','noindex, nofollow, noarchive');
    }
    public function test_ordered_gallery_captions_and_explicit_comparisons_render(): void
    {
        Storage::fake('public');$project=Project::firstOrFail();
        $project->update(['gallery'=>[
            ['upload'=>'projects/gallery/second.jpg','alt'=>'Second room','caption'=>'A room for gathering'],
            ['url'=>'https://example.com/first.jpg','alt'=>'First room'],
        ],'gallery_uploads'=>['projects/gallery/legacy.jpg'],
        'before_gallery'=>[['url'=>'https://example.com/before.jpg','after_upload'=>'projects/comparisons/after.jpg','alt'=>'Living room','caption'=>'A considered transformation']]]);
        $project->refresh();$this->assertCount(3,$project->approved_gallery_items);
        $this->assertStringContainsString('projects/gallery/second.jpg',$project->gallery_items[0]['url']);
        $this->assertSame('A room for gathering',$project->gallery_items[0]['caption']);
        $this->assertStringContainsString('projects/comparisons/after.jpg',$project->comparison_items[0]['after']);
        $this->get(route('project.show',$project->slug))->assertOk()->assertSee('A room for gathering')->assertSee('A considered transformation');
        $project->update(['gallery'=>[],'gallery_uploads'=>[],'hide_preview_gallery'=>true]);
        $this->assertSame([],$project->fresh()->gallery_items);
    }
    public function test_unverified_legacy_comparison_never_uses_placeholder_after_image(): void
    {
        $project=Project::firstOrFail();
        $project->update(['gallery'=>[],'gallery_uploads'=>[],'before_gallery'=>[['url'=>'https://example.com/before.jpg']]]);
        $this->assertSame([],$project->fresh()->comparison_items);
    }
    public function test_case_study_workspace_saves_same_project_record(): void
    {
        $this->actingAs($this->admin());Filament::setCurrentPanel(Filament::getPanel('admin'));
        $project=Project::firstOrFail();
        Livewire::test(EditProjectCaseStudy::class,['record'=>$project->getRouteKey()])
            ->fillForm(['project_brief'=>'A test brief','design_approach'=>'A test approach','scope_of_work'=>'A test scope','results_verified'=>false])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('A test brief',$project->fresh()->project_brief);
        $this->assertSame('In progress',$project->fresh()->case_study_status);$this->assertSame(54,Project::count());
    }
}
