<?php
namespace App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Support\ProjectFields;
use Filament\Schemas\Schema;
class EditProjectPhotos extends ProjectEditPage
{
    protected static ?string $navigationLabel='Photos';
    public function getTitle(): string {return 'Photos — '.$this->record->title;}
    public function getSubheading(): ?string {return 'Add, remove and reorder photos without waiting for originals. Gallery changes save immediately; Save changes applies only to review imagery.';}
    public function form(Schema $schema): Schema {return $schema->components(ProjectFields::photos())->columns(1);}
}
