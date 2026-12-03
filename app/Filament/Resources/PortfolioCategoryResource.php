<?php
namespace App\Filament\Resources;

use App\Models\PortfolioCategory;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\{TextInput,Textarea,Toggle,Select,MarkdownEditor,Repeater,FileUpload,DateTimePicker};
use Filament\Tables\{Table,Columns\TextColumn,Columns\IconColumn};
use App\Filament\Resources\PortfolioCategoryResource\Pages;

class PortfolioCategoryResource extends Resource
{
    protected static ?string $model = PortfolioCategory::class;
    protected static ?string $navigationLabel='Categories';
    protected static ?int $navigationSort=3;
    protected static string|\UnitEnum|null $navigationGroup='Portfolio & case studies';
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-folder-open';
    protected static ?string $recordTitleAttribute='title';

    public static function form(Schema $schema): Schema
    {
        $sections=[

    Section::make('Portfolio category')->schema([
        \App\Filament\Support\ContentFields::title(),\App\Filament\Support\ContentFields::slug(),
        TextInput::make('tagline'),Textarea::make('description')->rows(3),TextInput::make('hero_image')->label('Original photography URL'),\App\Filament\Support\ContentFields::photo('hero_upload','portfolio/categories','Choose category cover'),
        TextInput::make('sort_order')->numeric()->default(0),Toggle::make('is_published'),Toggle::make('content_verified')->helperText('Confirm category imagery, copy, titles and every linked project.'),
    ])->columns(2),
    Section::make('Temporary staging hero')->description('Staging image only; never displayed after launch.')->schema([TextInput::make('preview_hero_image')->url()->label('Temporary cover URL')])->collapsed(),
    Section::make('SEO')->schema([TextInput::make('meta_title'),Textarea::make('meta_description'),TextInput::make('seo_locality')->label('Verified locality (optional)')->helperText('Only specify a city genuinely relevant to this content; the studio is based in Scottsdale.'),
        TextInput::make('seo_share_image')->label('Social preview image URL')->url()->helperText('Use approved imagery only.')]),
        ];
        return $schema->components(\App\Filament\Support\Workspace::tabs(['Category'=>[$sections[0]],'Advanced'=>[$sections[1],$sections[2]]]))->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('title')->searchable(),TextColumn::make('slug')->toggleable(isToggledHiddenByDefault:true),IconColumn::make('is_published')->boolean(),TextColumn::make('projects_count')->counts('projects')->label('Projects')])->defaultSort('updated_at', 'desc')->paginated([10,25,50])->defaultPaginationPageOption(10);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPortfolioCategories::route('/'),
            'create' => Pages\CreatePortfolioCategory::route('/create'),
            'edit' => Pages\EditPortfolioCategory::route('/{record}/edit'),
        ];
    }
}
