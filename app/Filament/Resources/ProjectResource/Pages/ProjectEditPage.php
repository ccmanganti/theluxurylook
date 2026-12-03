<?php
namespace App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Resources\ProjectResource;
use Filament\Actions\{Action,ActionGroup,RestoreAction};
use Filament\Resources\Pages\EditRecord;
abstract class ProjectEditPage extends EditRecord
{
    protected static string $resource=ProjectResource::class;
    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label('Preview saved project')->icon('heroicon-o-eye')->url(fn()=>route('cms.preview.project',$this->record))->openUrlInNewTab()->visible(fn()=>!$this->record->trashed()),
            ActionGroup::make([ProjectResource::deleteProjectAction()->successRedirectUrl(ProjectResource::getUrl('index'))])->label('More actions')->icon('heroicon-m-ellipsis-horizontal')->tooltip('Delete project')->visible(fn()=>!$this->record->trashed()),
            RestoreAction::make()->label('Restore project')->visible(fn()=> $this->record->trashed())->successRedirectUrl(ProjectResource::getUrl('index')),
        ];
    }
}
