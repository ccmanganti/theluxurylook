<?php
namespace App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Support\ProjectFields;
use Filament\Schemas\Schema;
class EditProjectPhotos extends ProjectEditPage
{
    protected static ?string $navigationLabel='Photos';
    public function getTitle(): string {return 'Photos — '.$this->record->title;}
    public function getSubheading(): ?string {return 'Choose the cover, manage the gallery, and save. Drag photographs to reorder them.';}
    public function form(Schema $schema): Schema {return $schema->components(ProjectFields::photos())->columns(1);}
}
