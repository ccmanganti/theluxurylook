<?php
namespace App\Filament\Resources;

use App\Models\Service;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\{TextInput,Textarea,Toggle,Select,MarkdownEditor,Repeater,FileUpload,DateTimePicker};
use Filament\Tables\{Table,Columns\TextColumn,Columns\IconColumn};
use App\Filament\Resources\ServiceResource\Pages;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;
    protected static ?string $navigationLabel='Services';
    protected static ?int $navigationSort=2;
    protected static string|\UnitEnum|null $navigationGroup='Website';
    protected static string|\BackedEnum|null $navigationIcon='heroicon-o-rectangle-group';

    public static function form(Schema $schema): Schema
    {
        $sections=[

    Section::make('Service offering')->schema([
        TextInput::make('title')->required(),TextInput::make('slug')->required()->unique(ignoreRecord: true),
        Textarea::make('summary')->rows(3),MarkdownEditor::make('body')->columnSpanFull(),
        TextInput::make('cover_image')->label('Legacy CDN image URL')->columnSpanFull(),
        FileUpload::make('cover_upload')->disk('public')->directory('services')->image(),
        TextInput::make('sort_order')->numeric()->default(0),Toggle::make('is_published'),Toggle::make('content_verified')->helperText('Approve original service details and imagery before go-live.'),
    ])->columns(2),
    Section::make('Temporary service image')->description('Visible only in the development preview, not after launch.')->schema([TextInput::make('preview_cover_image')->url()->label('Temporary cover URL')])->collapsed(),
    Section::make('SEO')->schema([TextInput::make('meta_title'),Textarea::make('meta_description'),TextInput::make('seo_locality')->label('Verified locality (optional)')->helperText('Only specify a city genuinely relevant to this content; the studio is based in Scottsdale.'),
        TextInput::make('seo_share_image')->label('Social preview image URL')->url()->helperText('Use approved imagery only.')]),
        ];
        return $schema->components(\App\Filament\Support\Workspace::tabs(['Content'=>[$sections[0]],'Advanced'=>[$sections[1],$sections[2]]]))->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('title')->searchable(),TextColumn::make('slug')->toggleable(isToggledHiddenByDefault:true),IconColumn::make('is_published')->boolean(),TextColumn::make('sort_order')->sortable()->toggleable(isToggledHiddenByDefault:true)])->defaultSort('updated_at', 'desc')->paginated([10,25,50])->defaultPaginationPageOption(10);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServices::route('/'),
            'create' => Pages\CreateService::route('/create'),
            'edit' => Pages\EditService::route('/{record}/edit'),
        ];
    }
}
