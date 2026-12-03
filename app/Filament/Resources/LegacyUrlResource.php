<?php
namespace App\Filament\Resources;

use App\Models\LegacyUrl;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\{TextInput,Textarea,Toggle,Select,MarkdownEditor,Repeater,FileUpload,DateTimePicker};
use Filament\Tables\{Table,Columns\TextColumn,Columns\IconColumn};
use App\Filament\Resources\LegacyUrlResource\Pages;

class LegacyUrlResource extends Resource
{
    protected static ?string $model = LegacyUrl::class;
    protected static ?string $navigationLabel='URL & SEO audit';
    protected static ?int $navigationSort=1;
    protected static string|\UnitEnum|null $navigationGroup='Technical settings';
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-link';

    public static function form(Schema $schema): Schema
    {
        $sections=[

    Section::make('Original URL')->schema([
        TextInput::make('path')->required()->unique(ignoreRecord: true),
        TextInput::make('source_url')->required(),TextInput::make('content_type'),
        Toggle::make('included_in_original_sitemap'),
    ]),
    Section::make('Migration decision')->schema([
        Select::make('status')->options(['needs_content'=>'Needs content','ready'=>'Verified / Ready','redirect'=>'301 Redirect','retired'=>'Retired / Approved'])->required(),
        TextInput::make('redirect_to')->helperText('Only absolute local paths starting with /; use only when redirect is approved.'),
        Textarea::make('migration_notes')->rows(5),
    ]),
        ];
        return $schema->components(\App\Filament\Support\Workspace::tabs(['Original URL'=>[$sections[0]],'Migration decision'=>[$sections[1]]]))->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('path')->searchable()->copyable(),TextColumn::make('content_type'),TextColumn::make('status')->badge(),IconColumn::make('included_in_original_sitemap')->boolean()])->defaultSort('updated_at', 'desc')->paginated([10,25,50])->defaultPaginationPageOption(10);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLegacyURLAudit::route('/'),
            'create' => Pages\CreateLegacyUrl::route('/create'),
            'edit' => Pages\EditLegacyUrl::route('/{record}/edit'),
        ];
    }
}
