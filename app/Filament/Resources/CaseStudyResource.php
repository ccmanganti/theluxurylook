<?php
namespace App\Filament\Resources;
use App\Filament\Resources\CaseStudyResource\Pages\ListCaseStudies;
use App\Models\Project;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\{ImageColumn,TextColumn,IconColumn};
use Filament\Tables\Filters\{Filter,SelectFilter,TernaryFilter};
use Illuminate\Database\Eloquent\Builder;
class CaseStudyResource extends Resource
{
    protected static ?string $model=Project::class;
    protected static ?string $slug='case-studies';
    protected static ?string $navigationLabel='Case studies';
    protected static string|\UnitEnum|null $navigationGroup='Portfolio & case studies';
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-document-text';
    protected static ?int $navigationSort=2;
    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('admin_cover')->state(fn(Project $record)=>\App\Support\ProjectGallery::adminCover($record))->label('Cover')->square()->imageSize(48)->toggleable(isToggledHiddenByDefault:true),
            TextColumn::make('title')->label('Project')->searchable(['title','slug','preview_title'])->sortable()->description(fn(Project $record)=>$record->category?->title)->wrap(),
            TextColumn::make('category.title')->label('Category')->toggleable(isToggledHiddenByDefault:true),
            TextColumn::make('case_study_type')->label('Study type')->placeholder('Not selected')->toggleable(isToggledHiddenByDefault:true),
            TextColumn::make('case_study_status')->label('Progress')->badge()->color(fn(string $state)=>match($state){'Outcomes verified'=>'success','In progress'=>'warning',default=>'gray'}),
            IconColumn::make('builder_featured')->label('Builder feature')->boolean()->toggleable(isToggledHiddenByDefault:true),
            TextColumn::make('updated_at')->since()->sortable()->toggleable(isToggledHiddenByDefault:true),
        ])->filters([
            SelectFilter::make('portfolio_category_id')->label('Category')->relationship('category','title'),
            Filter::make('started')->label('Case study started')->query(fn(Builder $query)=>$query->where(fn(Builder $q)=>$q->whereNotNull('project_brief')->orWhereNotNull('design_approach')->orWhereNotNull('scope_of_work')->orWhereNotNull('result_statement'))),
            TernaryFilter::make('results_verified')->label('Verified outcomes'),TernaryFilter::make('builder_featured')->label('Builder feature'),
        ])->recordUrl(fn(Project $record)=>ProjectResource::getUrl('case-study',['record'=>$record]))->recordActions([
            Action::make('editCaseStudy')->label('Edit case study')->icon('heroicon-o-pencil-square')->url(fn(Project $record)=>ProjectResource::getUrl('case-study',['record'=>$record])),
            Action::make('preview')->label('Preview')->icon('heroicon-o-eye')->url(fn(Project $record)=>route('cms.preview.project',$record))->openUrlInNewTab(),
        ])->modifyQueryUsing(fn(Builder $query)=>$query->with('category'))->paginated([10,25,50])->defaultSort('updated_at','desc')->defaultPaginationPageOption(10);
    }
    public static function getPages(): array {return ['index'=>ListCaseStudies::route('/')];}
}
