<?php
namespace App\Filament\Resources\PostResource\Pages;
use App\Filament\Resources\PostResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
class ListBlogArticles extends ListRecords
{
    protected static string $resource=PostResource::class;
    public function getTitle(): string {return 'Journal articles';}
    public function getSubheading(): ?string {return 'Write and organize stories, replace covers, save drafts and approve content for publication.';}
    protected function getHeaderActions(): array {return [CreateAction::make()->label('Write new article')];}
}
