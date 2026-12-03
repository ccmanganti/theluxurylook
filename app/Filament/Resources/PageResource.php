<?php
namespace App\Filament\Resources;

use App\Models\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\{TextInput,Textarea,Toggle,Select,MarkdownEditor,Repeater,FileUpload,DateTimePicker};
use Filament\Tables\{Table,Columns\TextColumn,Columns\IconColumn};
use App\Filament\Resources\PageResource\Pages;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;
    protected static ?string $navigationLabel='Website pages';
    protected static ?int $navigationSort=1;
    protected static string|\UnitEnum|null $navigationGroup='Website';
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-document-duplicate';

    public static function form(Schema $schema): Schema
    {
        $sections=[

    Section::make('Page content')->schema([
        TextInput::make('path')->required()->unique(ignoreRecord: true)->helperText('Keep exact legacy path, including the leading slash.'),
        TextInput::make('title')->required(),TextInput::make('eyebrow'),
        Textarea::make('intro')->rows(2),MarkdownEditor::make('body')->columnSpanFull(),
        TextInput::make('hero_image')->columnSpanFull(),
    ])->columns(2),
    Section::make('Dynamic sections & page presentation')->description('Reusable sections for editorial pages; the active public page automatically renders approved content blocks.')->schema([
        Select::make('layout_variant')->options(['editorial'=>'Editorial','split'=>'Split introduction','gallery'=>'Gallery','feature'=>'Visual feature','journal'=>'Journal'])->default('editorial'),
        TextInput::make('hero_video')->label('Optional background MP4 path')->helperText('Upload and optimize video before using; reduced-motion visitors see the static poster.'),
        TextInput::make('hero_video_poster')->label('Video poster image URL'),
        TextInput::make('youtube_url')->label('Optional YouTube or Vimeo video URL')->url()->columnSpanFull()->helperText('Loads only after the visitor selects Play; not an autoplay background.'),
        TextInput::make('cta_text')->label('Primary call to action'),TextInput::make('cta_url')->label('CTA destination'),
        Repeater::make('sections')->label('Page sections')->schema([
            Select::make('type')->options(['editorial'=>'Editorial story','gallery'=>'Image gallery','statement'=>'Pull quote / Statement','services'=>'Service CTA','video'=>'Video / Media','youtube'=>'YouTube/Vimeo Film Overlay','cta'=>'Inquiry CTA'])->required(),
            TextInput::make('eyebrow'),TextInput::make('heading')->required(),Textarea::make('body')->rows(3),
            TextInput::make('image_url')->label('Image URL')->url(),
            TextInput::make('youtube_url')->label('YouTube or Vimeo link')->url(),
            TextInput::make('cta_text'),TextInput::make('cta_url'),
        ])->reorderable()->collapsible()->collapsed()->columns(2)->columnSpanFull(),
    ])->columns(2),
    Section::make('SEO and launch readiness')->schema([
        TextInput::make('meta_title')->maxLength(255),Textarea::make('meta_description'),TextInput::make('seo_locality')->label('Verified locality (optional)')->helperText('Only specify a city genuinely relevant to this content; the studio is based in Scottsdale.'),
        TextInput::make('seo_share_image')->label('Social preview image URL')->url()->helperText('Use approved imagery only.'),
        Toggle::make('is_published'),Toggle::make('content_verified'),
    ]),
        ];
        return $schema->components(\App\Filament\Support\Workspace::tabs(['Content'=>[$sections[0]],'Layout & media'=>[$sections[1]],'Publishing & SEO'=>[$sections[2]]]))->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('title')->searchable(),TextColumn::make('path')->searchable(),IconColumn::make('content_verified')->boolean(),IconColumn::make('is_published')->boolean()])->defaultSort('updated_at', 'desc')->paginated([10,25,50])->defaultPaginationPageOption(10);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }
}
