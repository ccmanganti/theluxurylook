<?php
namespace App\Filament\Support;

use Filament\Forms\Components\{FileUpload,MarkdownEditor,TextInput,Textarea,Toggle};
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\{Get,Set};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class ContentFields
{
    public static function title(): TextInput
    {
        return TextInput::make('title')->required()->maxLength(250)->live(onBlur:true)
            ->afterStateUpdated(function(Get $get,Set $set,?string $state,?Model $record):void{
                if(!$record && blank($get('slug')))$set('slug',Str::slug($state??''));
            });
    }
    public static function slug(): TextInput
    {
        return TextInput::make('slug')->label('Website link (URL slug)')->required()->maxLength(250)
            ->regex('/^[a-z0-9]+(?:-+[a-z0-9]+)*$/')->unique(ignoreRecord:true)
            ->disabledOn('edit')->dehydrated(fn(string $operation):bool=>$operation==='create')
            ->helperText('Generated from the title when creating a record. Existing links are locked to protect SEO.');
    }
    public const MAX_PHOTO_KB=30720;

    public static function imageUpload(string $name,string $directory,string $label='Upload photo'): FileUpload
    {
        return FileUpload::make($name)->label($label)->disk('public')->visibility('public')->directory($directory)
            ->image()->acceptedFileTypes(['image/jpeg','image/png','image/webp'])->maxSize(self::MAX_PHOTO_KB)
            ->maxParallelUploads(1)->automaticallyResizeImagesMode('contain')
            ->automaticallyResizeImagesToWidth('2560')->automaticallyResizeImagesToHeight('2560');
    }

    public static function photo(string $name,string $directory,string $label='Upload photo'): FileUpload
    {
        return self::imageUpload($name,$directory,$label)->imageEditor()->imagePreviewHeight('180')
            ->helperText('JPG, PNG or WebP, up to 30 MB each. Large images are resized for the website without cropping. Keep your original files.');
    }
    public static function editor(string $name,string $directory): MarkdownEditor
    {
        return MarkdownEditor::make($name)->toolbarButtons([
            ['bold','italic','link'],['heading'],['blockquote','bulletList','orderedList'],['table','attachFiles'],['undo','redo'],
        ])->fileAttachmentsDisk('public')->fileAttachmentsDirectory($directory)
            ->fileAttachmentsAcceptedFileTypes(['image/jpeg','image/png','image/webp'])->fileAttachmentsMaxSize(self::MAX_PHOTO_KB)->columnSpanFull();
    }
    public static function publishing(): Section
    {
        return Section::make('Publication status')->description('Save unpublished content as a draft. Published but unapproved items are visible on the migration review site only; production also requires approval.')->schema([
            Toggle::make('is_published')->label('Show on website')->default(false)->helperText('Turn off to hide this content without deleting its record.'),
            Toggle::make('content_verified')->label('Content and image rights approved')->default(false)->helperText('Approve only after reviewing text, ownership, client permissions and factual claims.'),
            Toggle::make('seo_noindex')->label('Exclude from search engines')->helperText('Keep enabled if the page should be visible but not indexed.'),
        ])->columns(1);
    }
    public static function seo(): Section
    {
        return Section::make('Search and sharing settings')->description('Optional. The website uses the title and description if left blank.')->schema([
            TextInput::make('meta_title')->label('Search result title')->maxLength(255)->helperText('Aim for 50–60 characters.'),
            Textarea::make('meta_description')->label('Search result description')->rows(3)->maxLength(500)->helperText('Aim for a useful summary of 140–160 characters.'),
            TextInput::make('seo_locality')->label('Relevant city or area')->maxLength(250),
            TextInput::make('seo_share_image')->label('Social sharing image URL')->url(),
            TextInput::make('seo_image_alt')->label('Cover image description (alt text)')->maxLength(250),
        ])->columns(2)->collapsed();
    }
}
