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
    public function test_gallery_accepts_more_than_four_and_preserves_upload_order(): void
    {
        Storage::fake('public');
        $project=Project::firstOrFail();
        $files=collect(range(1,7))->map(fn($n)=>UploadedFile::fake()->image("photo-$n.jpg",1200,800)->size(3000))->all();
        Livewire::test(EditProjectPhotos::class,['record'=>$project->getRouteKey()])
            ->fillForm(['gallery_uploads'=>$files])->call('save')->assertHasNoFormErrors();
        $saved=$project->fresh()->gallery_uploads;
        $this->assertCount(7,$saved);
        foreach($saved as $path) Storage::disk('public')->assertExists($path);
        $this->assertSame(['required','file','max:30720'],config('livewire.temporary_file_upload.rules'));
    }
}
