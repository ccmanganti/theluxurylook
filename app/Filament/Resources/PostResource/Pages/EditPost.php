<?php
namespace App\Filament\Resources\PostResource\Pages;
use App\Filament\Resources\PostResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
class EditPost extends EditRecord
{
    protected static string $resource=PostResource::class;
    protected function getHeaderActions(): array {return [Action::make('preview')->label('Preview saved article')->icon('heroicon-o-eye')->url(fn()=>route('cms.preview.post',$this->record))->openUrlInNewTab()];}
}
