@php
  $ratio = $ratio ?? 'landscape';
  $label = $project->display_title;
  $cover = $project->hero_url ?: ($project->gallery_items[0]['url'] ?? null);
@endphp
<a class="x-project-card x-project-card--{{ $ratio }}" data-category-slug="{{ $project->category?->slug ?? '' }}" href="{{ route('project.show',$project->slug) }}" aria-label="Explore {{ $label }}">
 <figure class="x-project-media x-media x-media--{{ $ratio }} tll-portfolio-frame" data-portfolio-frame>
  @include('site.partials.portfolio-image',['source'=>$cover,'preferred'=>480,'alt'=>$project->seo_image_alt ?: $label])
  <span class="x-project-open">VIEW CASE STUDY ↗</span>
 </figure>
 <div class="x-project-meta"><div><span>{{ $project->category?->title ?? 'Selected Work' }}@if($project->location) · {{ $project->location }}@endif</span><h3>{{ $label }}</h3></div><span aria-hidden="true">↗</span></div>
</a>
