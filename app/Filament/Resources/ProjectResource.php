<?php
namespace App\Filament\Resources;

use App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Support\ProjectFields;
use App\Models\Project;
use Filament\Actions\{Action,EditAction};
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Filament\Tables\Columns\{ImageColumn,TextColumn,IconColumn};
use Filament\Tables\Filters\{SelectFilter,TernaryFilter};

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
            ImageColumn::make('hero_url')->label('Cover')->square(),
            TextColumn::make('title')->label('Project')->searchable(['title','preview_title','slug','location'])->sortable()->description(fn(Project $record):?string=>$record->location?:$record->preview_title)->wrap(),
            TextColumn::make('category.title')->label('Category')->sortable()->wrap(),
            TextColumn::make('approved_photo_count')->label('Gallery photos')->state(fn(Project $record):int=>count($record->approved_gallery_items))->badge()->color(fn($state)=>$state>0?'success':'gray'),
            TextColumn::make('publication_status')->label('Status')->badge()->color(fn(string $state):string=>match($state){'Approved'=>'success','Needs review'=>'warning',default=>'gray'}),
            IconColumn::make('featured')->label('Homepage')->boolean()->toggleable(isToggledHiddenByDefault:true),
            TextColumn::make('updated_at')->label('Updated')->since()->sortable()->toggleable(),
        ])->filters([
            SelectFilter::make('portfolio_category_id')->label('Category')->relationship('category','title'),
            TernaryFilter::make('is_published')->label('Website visibility')->trueLabel('Visible')->falseLabel('Draft / hidden'),
            TernaryFilter::make('content_verified')->label('Content approved'),
            TernaryFilter::make('featured')->label('Homepage feature'),
        ])->recordActions([
            EditAction::make()->label('Details'),
            Action::make('photos')->label('Photos')->icon('heroicon-o-camera')->url(fn(Project $record)=>static::getUrl('photos',['record'=>$record])),
            Action::make('caseStudy')->label('Case study')->icon('heroicon-o-document-text')->url(fn(Project $record)=>static::getUrl('case-study',['record'=>$record])),
            Action::make('preview')->label('Preview')->icon('heroicon-o-eye')->url(fn(Project $record)=>route('cms.preview.project',$record))->openUrlInNewTab(),
        ])->defaultSort('updated_at','desc')->defaultPaginationPageOption(25);
    }
    public static function getRecordSubNavigation(Page $page): array
    {return $page->generateNavigationItems([Pages\EditProject::class,Pages\EditProjectPhotos::class,Pages\EditProjectCaseStudy::class]);}
    public static function getPages(): array
    {
        return ['index'=>Pages\ListProjects::route('/'),'create'=>Pages\CreateProject::route('/create'),'edit'=>Pages\EditProject::route('/{record}/edit'),
            'photos'=>Pages\EditProjectPhotos::route('/{record}/photos'),'case-study'=>Pages\EditProjectCaseStudy::route('/{record}/case-study')];
    }
}
