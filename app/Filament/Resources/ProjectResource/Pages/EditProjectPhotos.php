<?php
namespace App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Support\ProjectFields;
use Filament\Schemas\Schema;
class EditProjectPhotos extends ProjectEditPage
{
    protected static ?string $navigationLabel='Photos';
    public function getTitle(): string {return 'Photos — '.$this->record->title;}
    public function getSubheading(): ?string {return 'Add, remove and reorder photos without waiting for originals. Gallery changes save immediately; Save changes applies only to review imagery.';}
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return \Illuminate\Support\Arr::only($data,['hide_preview_gallery','preview_cover_image','preview_gallery']);
    }
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return \Illuminate\Support\Arr::only($data,['hide_preview_gallery','preview_cover_image','preview_gallery']);
    }
    public function form(Schema $schema): Schema {return $schema->components(ProjectFields::photos())->columns(1);}
}
