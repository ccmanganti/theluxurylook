<?php
namespace App\Filament\Resources\ProjectResource\Pages;
class EditProject extends ProjectEditPage
{
    protected static ?string $navigationLabel='Project details';
    public function getSubheading(): ?string {return 'Update the project name, category, story and publication settings. Use Photos or Case study above for the rest.';}
}
