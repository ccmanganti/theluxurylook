<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Project extends Model
{
    use SoftDeletes;

    protected $table = 'projects';

    protected static function booted(): void
    {
        static::creating(function(Project $project): void {
            if(blank($project->slug)) $project->slug=static::availableSlug($project->title);
        });
    }

    public static function availableSlug(string $title): string
    {
        $base=substr(Str::slug($title),0,220) ?: 'project';
        $base=rtrim($base,'-');
        $slug=$base;$number=2;
        while(static::withTrashed()->where('slug',$slug)->exists() || LegacyUrl::where('path','/portfolios/'.$slug)->exists()){
            $slug=$base.'-'.$number++;
        }
        return $slug;
    }
    protected $fillable = ['portfolio_category_id', 'slug', 'title', 'preview_title', 'location', 'summary', 'story', 'cover_image', 'cover_upload', 'preview_cover_image', 'gallery', 'gallery_uploads', 'preview_gallery', 'meta_title', 'meta_description', 'seo_locality', 'seo_share_image', 'seo_location', 'seo_og_image', 'seo_noindex', 'seo_focus_location', 'seo_image_alt', 'project_brief', 'design_approach', 'scope_of_work', 'result_statement', 'results_verified', 'metrics', 'before_gallery', 'hide_preview_gallery', 'client_quote', 'quote_attribution', 'featured', 'builder_featured', 'case_study_type', 'is_published', 'content_verified', 'sort_order'];
    protected function casts(): array { return ['featured' => 'boolean', 'builder_featured' => 'boolean', 'seo_noindex' => 'boolean', 'is_published' => 'boolean', 'content_verified' => 'boolean', 'gallery' => 'array', 'gallery_uploads' => 'array', 'preview_gallery' => 'array', 'metrics' => 'array', 'before_gallery' => 'array', 'results_verified' => 'boolean', 'hide_preview_gallery'=>'boolean']; }

    public function getDisplayTitleAttribute(): string
    {
        // Working titles are design-review labels. Live URLs always use approved titles.
        return (!config('site.launch_ready') && !$this->content_verified && $this->preview_title)
            ? $this->preview_title : $this->title;
    }

    public function getHeroUrlAttribute(): ?string
    {
        if ($this->cover_upload) return \Illuminate\Support\Facades\Storage::disk('public')->url($this->cover_upload);
        if ($this->cover_image) return $this->cover_image;
        if (!config('site.launch_ready') && !$this->content_verified && $this->preview_cover_image) return $this->preview_cover_image;
        return null;
    }

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PortfolioCategory::class, 'portfolio_category_id');
    }
    public function getApprovedGalleryItemsAttribute(): array
    {
        $items=[];
        foreach ($this->gallery??[] as $photo) {
            if(is_array($photo) && ($item=\App\Support\PortfolioMedia::item($photo,$this->title))) $items[]=$item;
        }
        foreach ($this->gallery_uploads??[] as $path) {
            if($item=\App\Support\PortfolioMedia::item(['upload'=>$path],$this->title)) $items[]=$item;
        }
        return array_values(collect($items)->unique('url')->all());
    }
    public function getGalleryItemsAttribute(): array
    {
        $items=$this->approved_gallery_items;
        if(!$items && !$this->hide_preview_gallery && !config('site.launch_ready') && !$this->content_verified)
            return array_values(array_filter(array_map(fn($photo)=>is_array($photo)?\App\Support\PortfolioMedia::item($photo,$this->display_title):null,$this->preview_gallery??[])));
        return $items;
    }
    public function getComparisonItemsAttribute(): array
    {
        $items=[];$gallery=$this->approved_gallery_items;
        foreach($this->before_gallery??[] as $i=>$pair) {
            if(!is_array($pair))continue;
            $before=\App\Support\PortfolioMedia::url($pair['upload']??null,$pair['url']??null);
            $after=\App\Support\PortfolioMedia::url($pair['after_upload']??null,$pair['after_url']??null)??(empty($pair['after_unassigned'])?($gallery[$i]['url']??null):null);
            if($before && $after)$items[]=['before'=>$before,'after'=>$after,'alt'=>trim((string)($pair['alt']??''))?:$this->title,'caption'=>trim((string)($pair['caption']??''))];
        }
        return $items;
    }
    public function getPublicationStatusAttribute(): string
    {
        return $this->trashed()?'Deleted':(!$this->is_published?'Draft':($this->content_verified?'Approved':'Needs review'));
    }
    public function getCaseStudyStatusAttribute(): string
    {
        return $this->results_verified?'Outcomes verified':(filled($this->project_brief)||filled($this->design_approach)||filled($this->scope_of_work)||filled($this->result_statement)?'In progress':'Not started');
    }

    public function scopeVisibleOnSite($query)
    {
        $query->where('is_published', true);
        if (config('site.launch_ready')) {
            if (in_array('content_verified', $this->getFillable(), true)) {
                $query->where('content_verified', true);
            }
        }
        return $query;
    }

}
