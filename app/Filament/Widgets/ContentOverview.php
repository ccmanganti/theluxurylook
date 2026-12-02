<?php
namespace App\Filament\Widgets;
use App\Filament\Resources\{CaseStudyResource,PortfolioCategoryResource,PostResource,ProjectResource};
use App\Models\{PortfolioCategory,Post,Project};
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
class ContentOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $approved=Project::where('is_published',true)->where('content_verified',true)->count();
        return [
            Stat::make('Portfolio projects',Project::count())->description($approved.' approved for launch · Manage details and photos')->icon('heroicon-o-photo')->url(ProjectResource::getUrl('index')),
            Stat::make('Case studies',Project::whereNotNull('project_brief')->count())->description('Projects with a client brief · Write the design story')->icon('heroicon-o-document-text')->url(CaseStudyResource::getUrl('index')),
            Stat::make('Journal articles',Post::count())->description(Post::where('is_published',false)->count().' drafts · Write and publish stories')->icon('heroicon-o-book-open')->url(PostResource::getUrl('index')),
            Stat::make('Portfolio categories',PortfolioCategory::count())->description('Organize projects and category covers')->icon('heroicon-o-folder-open')->url(PortfolioCategoryResource::getUrl('index')),
        ];
    }
}
