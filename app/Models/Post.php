<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $table = 'posts';

    protected static function booted(): void
    {
        static::creating(function(Post $post):void{
            if(filled($post->slug))return;
            $base=rtrim(substr(\Illuminate\Support\Str::slug($post->title),0,220),'-') ?: 'article';
            $slug=$base;$number=2;
            while(static::where('slug',$slug)->exists() || LegacyUrl::where('path','/blog/'.$slug)->exists()) $slug=$base.'-'.$number++;
            $post->slug=$slug;
        });
    }
    protected $fillable = ['slug', 'title', 'excerpt', 'body', 'cover_image', 'cover_upload', 'meta_title', 'meta_description', 'category', 'source_url', 'source_attribution', 'author_name', 'seo_locality', 'seo_share_image', 'seo_location', 'seo_og_image', 'seo_noindex', 'seo_focus_location', 'seo_image_alt', 'is_published', 'content_verified', 'published_at'];
    protected function casts(): array { return ['is_published' => 'boolean', 'content_verified' => 'boolean', 'published_at' => 'datetime', 'seo_noindex' => 'boolean']; }

    public function getHeroUrlAttribute(): ?string
    {
        return $this->cover_upload
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->cover_upload)
            : \App\Support\JournalMedia::resolve($this->slug, $this->cover_image);
    }

    public function getPublicationStatusAttribute(): string
    {
        return !$this->is_published?'Draft':($this->content_verified?'Approved':'Needs review');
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
