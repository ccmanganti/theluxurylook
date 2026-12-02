<?php
namespace App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Support\ProjectFields;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
class EditProjectCaseStudy extends ProjectEditPage
{
    protected static ?string $navigationLabel='Case study';
    public function getTitle(): string {return 'Case study — '.$this->record->title;}
    public function getSubheading(): ?string {return 'Describe the transformation, pair before and after photos, and approve evidence-backed outcomes.';}
    public function form(Schema $schema): Schema {return $schema->components(ProjectFields::caseStudy())->columns(1);}
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if($data['results_verified']??false){
            foreach($data['metrics']??[] as $metric)if(blank($metric['source']??null))throw ValidationException::withMessages(['data.metrics'=>'Add an evidence source for each result before approving outcomes.']);
            if(filled($data['client_quote']??null)&&blank($data['quote_attribution']??null))throw ValidationException::withMessages(['data.quote_attribution'=>'Provide approved attribution before publishing client feedback.']);
        }
        return $data;
    }
}
