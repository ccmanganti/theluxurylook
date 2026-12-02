<?php
namespace App\Filament\Resources\CaseStudyResource\Pages;
use App\Filament\Resources\{CaseStudyResource,ProjectResource};
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
class ListCaseStudies extends ListRecords
{
    protected static string $resource=CaseStudyResource::class;
    public function getTitle(): string {return 'Case studies';}
    public function getSubheading(): ?string {return 'Every portfolio project can become a case study. Select a project to write its story, add before-and-after photographs and document verified outcomes.';}
    protected function getHeaderActions(): array {return [Action::make('projects')->label('Manage portfolio projects')->icon('heroicon-o-photo')->url(ProjectResource::getUrl('index'))];}
}
