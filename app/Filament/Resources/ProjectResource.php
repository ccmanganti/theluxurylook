<?php
namespace App\Filament\Resources;

use App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Support\ProjectFields;
use App\Models\Project;
use Filament\Actions\{Action,ActionGroup,EditAction,DeleteAction,RestoreAction};
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Filament\Tables\Columns\{ImageColumn,TextColumn,IconColumn};
use Filament\Tables\Filters\{SelectFilter,TernaryFilter,TrashedFilter};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProjectResource extends Resource
{
    protected static ?string $model=Project::class;
    protected static ?string $navigationLabel='Portfolio projects';
    protected static string|\UnitEnum|null $navigationGroup='Portfolio & case studies';
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-photo';
    protected static ?int $navigationSort=1;
    protected static ?string $recordTitleAttribute='title';
    protected static ?SubNavigationPosition $subNavigationPosition=SubNavigationPosition::Top;
    public static function form(Schema $schema): Schema {return $schema->components(ProjectFields::details())->columns(1);}
    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('admin_cover')->state(fn(Project $record)=>\App\Support\ProjectGallery::adminCover($record))->label('Cover')->square()->imageSize(48)->toggleable(isToggledHiddenByDefault:true),
            TextColumn::make('title')->label('Project')->searchable(['title','preview_title','slug','location'])->sortable()->description(fn(Project $record):?string=>collect([$record->category?->title,$record->location])->filter()->implode(' · ') ?: null)->wrap(),
            TextColumn::make('category.title')->label('Category')->sortable()->toggleable(isToggledHiddenByDefault:true),
            TextColumn::make('approved_photo_count')->label('Photos')->state(fn(Project $record):int=>count($record->approved_gallery_items))->badge()->color(fn($state)=>$state>0?'success':'gray'),
            TextColumn::make('publication_status')->label('Status')->badge()->color(fn(string $state):string=>match($state){'Approved'=>'success','Needs review'=>'warning',default=>'gray'}),
            IconColumn::make('featured')->label('Homepage')->boolean()->toggleable(isToggledHiddenByDefault:true),
            TextColumn::make('updated_at')->label('Updated')->since()->sortable()->toggleable(isToggledHiddenByDefault:true),
        ])->filters([
            SelectFilter::make('portfolio_category_id')->label('Category')->relationship('category','title'),
            TernaryFilter::make('is_published')->label('Website visibility')->trueLabel('Visible')->falseLabel('Draft / hidden'),
            TernaryFilter::make('content_verified')->label('Content approved'),
            TernaryFilter::make('featured')->label('Homepage feature'),
            TrashedFilter::make()->label('Deleted projects'),
        ])->recordActions([
            EditAction::make()->label('Edit')->visible(fn(Project $record)=>!$record->trashed()),
            Action::make('photos')->label('Photos')->icon('heroicon-o-camera')->url(fn(Project $record)=>static::getUrl('photos',['record'=>$record]))->visible(fn(Project $record)=>!$record->trashed()),
            ActionGroup::make([
            Action::make('caseStudy')->label('Case study')->icon('heroicon-o-document-text')->url(fn(Project $record)=>static::getUrl('case-study',['record'=>$record]))->visible(fn(Project $record)=>!$record->trashed()),
            Action::make('preview')->label('Preview')->icon('heroicon-o-eye')->url(fn(Project $record)=>route('cms.preview.project',$record))->openUrlInNewTab()->visible(fn(Project $record)=>!$record->trashed()),
            static::deleteProjectAction(),
            ])->label('More actions')->icon('heroicon-m-ellipsis-horizontal')->tooltip('Case study, preview or delete')->visible(fn(Project $record)=>!$record->trashed()),
            RestoreAction::make()->label('Restore project')->visible(fn(Project $record)=>$record->trashed()),
        ])->recordUrl(fn(Project $record)=>$record->trashed()?null:static::getUrl('edit',['record'=>$record]))
            ->modifyQueryUsing(fn(Builder $query)=>$query->with('category'))->paginated([10,25,50])->defaultSort('updated_at','desc')->defaultPaginationPageOption(10);
    }
    public static function deleteProjectAction(): DeleteAction
    {
        return DeleteAction::make()->label('Delete project')->modalHeading('Delete this portfolio project?')
            ->modalDescription('This removes the project from the website and active project list. Its content, photos and URL are retained, and you can restore it using the Deleted projects filter.')
            ->modalSubmitActionLabel('Delete project')->successNotificationTitle('Project deleted. You can restore it from Deleted projects.');
    }
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
    public static function getRecordSubNavigation(Page $page): array
    {return $page->generateNavigationItems([Pages\EditProject::class,Pages\EditProjectPhotos::class,Pages\EditProjectCaseStudy::class]);}
    public static function getPages(): array
    {
        return ['index'=>Pages\ListProjects::route('/'),'create'=>Pages\CreateProject::route('/create'),'edit'=>Pages\EditProject::route('/{record}/edit'),
            'photos'=>Pages\EditProjectPhotos::route('/{record}/photos'),'case-study'=>Pages\EditProjectCaseStudy::route('/{record}/case-study')];
    }
}
