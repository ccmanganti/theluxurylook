<?php
namespace App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Resources\ProjectResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions\CreateAction;
class ListProjects extends ListRecords
{
    protected static string $resource=ProjectResource::class;
    public function getSubheading(): ?string {return 'Find a project, update its details, manage its photo gallery, or write its case study.';}
    protected function getHeaderActions(): array {return [CreateAction::make()->label('Add portfolio project')];}
}
