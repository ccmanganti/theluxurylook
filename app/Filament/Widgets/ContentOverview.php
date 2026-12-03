<?php
namespace App\Filament\Widgets;
use App\Filament\Resources\{CaseStudyResource,InquiryResource,PortfolioCategoryResource,PostResource,ProjectResource,PageResource,ServiceResource};
use App\Models\{Inquiry,Post,Project};
use Filament\Widgets\Widget;

class ContentOverview extends Widget
{
    protected string $view='filament.widgets.content-overview';
    protected int|string|array $columnSpan='full';
    protected static ?bool $isLazyLoaded=false;

    protected function getViewData(): array
    {
        return [
            'projects'=>Project::count(),'articles'=>Post::count(),
            'drafts'=>Project::where('is_published',false)->count(),
            'inquiries'=>Inquiry::where('status','new')->count(),
            'links'=>[
                'projects'=>ProjectResource::getUrl('index'),'newProject'=>ProjectResource::getUrl('create'),
                'studies'=>CaseStudyResource::getUrl('index'),'articles'=>PostResource::getUrl('index'),
                'newArticle'=>PostResource::getUrl('create'),'categories'=>PortfolioCategoryResource::getUrl('index'),
                'inquiries'=>InquiryResource::getUrl('index'),'pages'=>PageResource::getUrl('index'),'services'=>ServiceResource::getUrl('index'),
            ],
            'recent'=>Project::query()->orderByDesc('updated_at')->limit(4)->get()->map(fn(Project $p)=>[
                'title'=>$p->title,'status'=>$p->publication_status,'url'=>ProjectResource::getUrl('edit',['record'=>$p]),
                'photos'=>ProjectResource::getUrl('photos',['record'=>$p]),
            ]),
        ];
    }
}
