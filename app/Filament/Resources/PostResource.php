<?php
namespace App\Filament\Resources;
use App\Filament\Resources\PostResource\Pages;
use App\Filament\Support\ContentFields;
use App\Models\Post;
use Filament\Actions\{Action,EditAction};
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\{Section,Tabs};
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Forms\Components\{TextInput,Textarea,Select,DateTimePicker};
use Filament\Tables\Table;
use Filament\Tables\Columns\{ImageColumn,TextColumn};
use Filament\Tables\Filters\{SelectFilter,TernaryFilter};
class PostResource extends Resource
{
    protected static ?string $model=Post::class;
    protected static ?string $navigationLabel='Journal articles';
    protected static string|\UnitEnum|null $navigationGroup='Journal';
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-book-open';
    protected static ?int $navigationSort=1;
    protected static ?string $recordTitleAttribute='title';
    public static function categories(): array {return ['Interior Design'=>'Interior Design','Home Staging'=>'Home Staging','Real Estate'=>'Real Estate','Travel & Living'=>'Travel & Living','Seasonal Living'=>'Seasonal Living'];}
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Article workspace')->tabs([
                Tab::make('Write article')->icon('heroicon-o-pencil-square')->schema([
                    TextInput::make('title')->label('Article title')->required()->maxLength(250)->columnSpanFull(),
                    Select::make('category')->label('Topic')->options(static::categories())->searchable()->required(),
                    TextInput::make('author_name')->label('Author name')->maxLength(250),
                    Textarea::make('excerpt')->label('Short summary')->rows(3)->columnSpanFull()->helperText('Appears in the Journal listing.'),
                    ContentFields::editor('body','blog/inline')->label('Article body')->required()->helperText('Use the toolbar for headings, lists, links and images. Save before previewing.'),
                ])->columns(2),
                Tab::make('Cover photo')->icon('heroicon-o-photo')->schema([
                    Section::make('Article image')->description('The same cover appears on the Journal card and article header.')->schema([
                        ContentFields::photo('cover_upload','blog','Choose or replace cover photo'),
                        TextInput::make('cover_image')->label('Imported photo URL (optional)')->url(),
                    ])->columns(2),
                ]),
                Tab::make('Publish & SEO')->icon('heroicon-o-globe-alt')->schema([
                    DateTimePicker::make('published_at')->label('Article publication date')->seconds(false)->helperText('Displayed with the article; this is not an automatic publishing schedule.'),
                    ContentFields::publishing(),ContentFields::seo(),
                    Section::make('Website address')->schema([
                        TextInput::make('website_address')->label('Website address (automatic)')->readOnly()->dehydrated(false)
                            ->afterStateHydrated(fn(TextInput $component,?Post $record)=>$component->state($record?route('post.show',$record->slug):null))
                            ->helperText('Existing addresses stay the same when an article is renamed.'),
                    ])->visibleOn('edit')->collapsed(),
                    Section::make('Source and attribution')->schema([
                        TextInput::make('source_url')->label('Original published article URL')->url(),
                        TextInput::make('source_attribution')->label('Contributor or credit')->maxLength(255),
                    ])->collapsed(),
                ]),
            ])->persistTabInQueryString()->columnSpanFull(),
        ])->columns(1);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('hero_url')->label('Cover')->square()->imageSize(48),
            TextColumn::make('title')->label('Article')->searchable(['title','slug','excerpt'])->sortable()->wrap(),
            TextColumn::make('category')->label('Topic')->badge(),
            TextColumn::make('publication_status')->label('Status')->badge()->color(fn(string $state)=>match($state){'Approved'=>'success','Needs review'=>'warning',default=>'gray'}),
            TextColumn::make('published_at')->label('Article date')->date()->sortable()->placeholder('Not set'),
            TextColumn::make('updated_at')->label('Updated')->since()->sortable()->toggleable(isToggledHiddenByDefault:true),
        ])->filters([
            SelectFilter::make('category')->label('Topic')->options(static::categories()),
            TernaryFilter::make('is_published')->label('Website visibility')->trueLabel('Visible')->falseLabel('Draft / hidden'),
            TernaryFilter::make('content_verified')->label('Content approved'),
        ])->recordActions([
            EditAction::make()->label('Edit article'),
            Action::make('preview')->label('Preview')->icon('heroicon-o-eye')->url(fn(Post $record)=>route('cms.preview.post',$record))->openUrlInNewTab(),
        ])->paginated([10,25,50])->defaultSort('updated_at','desc')->defaultPaginationPageOption(10);
    }
    public static function getPages(): array {return ['index'=>Pages\ListBlogArticles::route('/'),'create'=>Pages\CreatePost::route('/create'),'edit'=>Pages\EditPost::route('/{record}/edit')];}
}
