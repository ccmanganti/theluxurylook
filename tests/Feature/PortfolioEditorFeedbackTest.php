<?php
namespace Tests\Feature;

use App\Filament\Resources\ProjectResource\Pages\{CreateProject,EditProjectPhotos,ListProjects};
use App\Models\{LegacyUrl,PortfolioCategory,Project,User};
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Config,Storage};
use Livewire\Livewire;
use Tests\TestCase;

class PortfolioEditorFeedbackTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('site.launch_ready',false);
        $this->seed();
        $this->actingAs(User::create(['name'=>'Editor','email'=>'feedback-test@example.test','password'=>'test-only-password','is_admin'=>true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }
    public function test_project_can_be_created_without_typing_url_and_duplicate_titles_get_unique_urls(): void
    {
        $category=PortfolioCategory::firstOrFail();
        Livewire::test(CreateProject::class)->fillForm(['title'=>'Test Living Room','portfolio_category_id'=>$category->id])
            ->call('create')->assertHasNoFormErrors();
        $project=Project::where('slug','test-living-room')->firstOrFail();
        $this->assertSame('Test Living Room',$project->title);
        $other=Project::create(['title'=>'Test Living Room','portfolio_category_id'=>$category->id]);
        $this->assertSame('test-living-room-2',$other->slug);
        $project->delete();
        $third=Project::create(['title'=>'Test Living Room','portfolio_category_id'=>$category->id]);
        $this->assertSame('test-living-room-3',$third->slug);
        $other->update(['title'=>'Renamed room']);
        $this->assertSame('test-living-room-2',$other->fresh()->slug);
    }
    public function test_delete_and_restore_preserve_project_and_remove_it_from_website_and_sitemap(): void
    {
        $project=Project::firstOrFail();
        $path='/portfolios/'.$project->slug;
        LegacyUrl::where('path',$path)->update(['status'=>'ready']);
        $this->get($path)->assertOk();
        Livewire::test(ListProjects::class)->callAction(TestAction::make('delete')->table($project))->assertHasNoActionErrors();
        $this->assertSoftDeleted($project);
        $this->get($path)->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee($path);
        $this->assertNotNull(Project::withTrashed()->find($project->id));
        $deleted=Project::withTrashed()->findOrFail($project->id);
        $this->assertTrue($deleted->trashed());
        Livewire::test(ListProjects::class)->filterTable('trashed',true)
            ->callAction(TestAction::make('restore')->table($deleted))->assertHasNoActionErrors();
        $this->assertFalse(Project::withTrashed()->findOrFail($project->id)->trashed());
        $this->get($path)->assertOk();
    }
    public function test_gallery_crosses_old_size_and_quantity_caps(): void
    {
        Storage::fake('public');
        $project=Project::firstOrFail();
        $rows=[];
        for($i=0;$i<100;$i++)$rows[]=['url'=>"https://example.test/photo-$i.jpg",'alt'=>'','caption'=>''];
        $project->update(['gallery'=>$rows,'gallery_uploads'=>[]]);
        // The fake reports a size of 64 MiB. This proves application validation
        // does not reject the file at 30 MiB; it is not a real 64 MiB HTTP transfer.
        $this->postJson(route('cms.gallery.upload',$project),[
            'photo'=>UploadedFile::fake()->image('large.jpg',1200,800)->size(65536),
            'upload_id'=>(string)\Illuminate\Support\Str::uuid(),
        ])->assertOk()->assertJsonPath('total',101)->assertJsonPath('pages',5);
        $this->assertCount(101,$project->fresh()->gallery);
        $this->assertSame(['required','file'],config('livewire.temporary_file_upload.rules'));
        $this->assertNull(\App\Filament\Support\ContentFields::imageUpload('test','projects/gallery')->getMaxSize());
        $this->assertNull(\App\Filament\Support\ContentFields::editor('test','blog/inline')->getFileAttachmentsMaxSize());
    }

    public function test_independent_gallery_uploads_pagination_removal_and_retry(): void
    {
        Storage::fake('public');
        $project=Project::firstOrFail();
        $project->update(['gallery'=>[],'gallery_uploads'=>[]]);
        $url=route('cms.gallery.upload',$project);
        $id=(string)\Illuminate\Support\Str::uuid();
        for($i=0;$i<30;$i++){
            $uuid=$i===0?$id:(string)\Illuminate\Support\Str::uuid();
            $this->postJson($url,['photo'=>UploadedFile::fake()->image("photo-$i.jpg",900,600),'upload_id'=>$uuid])->assertOk()->assertJsonPath('total',$i+1);
        }
        $this->postJson($url,['photo'=>UploadedFile::fake()->image('retry.jpg'),'upload_id'=>$id])->assertOk()->assertJsonPath('total',30);
        $snapshot=$this->getJson(route('cms.gallery.index',$project))->assertOk()->assertJsonCount(24,'items')->assertJsonPath('pages',2)->json();
        $this->get($snapshot['items'][0]['thumb'])->assertOk()->assertHeader('Content-Type','image/jpeg');
        $original=$project->fresh()->gallery[0]['upload'];
        $this->postJson(route('cms.gallery.change',$project),['version'=>$snapshot['version'],'action'=>'remove','index'=>0])->assertOk()->assertJsonPath('total',29);
        Storage::disk('public')->assertExists($original);
        $this->postJson(route('cms.gallery.change',$project),['version'=>$snapshot['version'],'action'=>'remove','index'=>0])->assertStatus(409);
        $this->postJson($url,['photo'=>UploadedFile::fake()->create('invalid.pdf',20),'upload_id'=>(string)\Illuminate\Support\Str::uuid()])->assertUnprocessable();
        $this->assertCount(29,$project->fresh()->gallery);
        $this->getJson(route('cms.gallery.index',$project).'?page=2')->assertOk()->assertJsonCount(5,'items');
        $this->actingAs(User::create(['name'=>'Visitor','email'=>'gallery-visitor@example.test','password'=>'test-password','is_admin'=>false]));
        $this->getJson(route('cms.gallery.index',$project))->assertForbidden();
    }
}
