@extends('layouts.site')
@php
    $slug = trim($page->path, '/');
    $pictures = config('editorial.pages.'.$slug, config('editorial.pages.fallback', []));
    $hero = $page->hero_image && \Illuminate\Support\Str::startsWith($page->hero_image, ['https://','http://']) ? $page->hero_image : ($page->hero_image ? \Illuminate\Support\Facades\Storage::disk('public')->url($page->hero_image) : ($pictures['image'] ?? ''));
@endphp
@section('content')
@if($slug === 'about')
 @include('site.partials.founder-about',['founder'=>$founder??null,'founderFilms'=>$founderFilms??collect()])
@else
 @php
 $heading = match($slug) {'the-studio'=>'A place to begin.','awards'=>'Work that speaks for itself.',default=>$page->title};
 $label = match($slug) {'the-studio'=>'THE DESIGN STUDIO / BY APPOINTMENT','awards'=>'PRESS / THE DESIGN HOUSE',default=>$page->eyebrow ?: 'THE LUXURY LOOK'};
 $action = match(true) {$slug==='awards'=>['portfolio.index','Explore selected projects'],$slug==='the-studio'=>['contact','Arrange a conversation'],str_contains($slug,'workshop')=>['education','Explore workshops'],default=>['contact','Ask the studio']};
 $detailHeading = match($slug) {'the-studio'=>'Visit the Scottsdale studio.','awards'=>'Recognition and the work.','digital-products'=>'Thoughtful resources.','yacht-interior-design-outfitting'=>'A considered approach.',default=>'Explore the details.'};
 @endphp
 <article class="tll-editorial-page">
 <section class="x-services-hero x-wrap"><div><span class="x-eyebrow">{{ $label }}</span><h1>{{ $heading }}</h1><p class="x-lead">{{ $page->intro }}</p><div class="x-actions"><a class="x-pill" href="{{ route($action[0]) }}">{{ $action[1] }} <span>↗</span></a><a class="x-underlink" href="#details">More details ↓</a></div></div>@if($hero)<div class="x-media x-media--portrait"><img src="{{ $hero }}" fetchpriority="high" width="1200" height="900" alt="Interior design inspiration"></div>@endif</section>
 <div id="details" class="x-wrap tll-service-editorial"><section class="tll-service-block"><div><span class="x-eyebrow">01 / THE DETAILS</span><h2>{{ $detailHeading }}</h2></div><div class="x-prose tll-service-copy">{!! \Illuminate\Support\Str::markdown($page->body ?? '',['html_input'=>'strip','allow_unsafe_links'=>false]) !!}<p><a class="x-underlink" href="{{ route('services') }}">Explore our services</a></p></div></section></div>
 </article>
@endif
@if(count($page->sections??[]))
<section class="x-page-modules x-wrap x-section" aria-label="More about this page">
 @foreach($page->sections as $i=>$section)
  @php $kind=$section['type']??'editorial'; @endphp
  <article class="x-page-module x-page-module--{{ $kind }}">
   <div><span class="x-eyebrow">{{ sprintf('%02d',$i+1) }} / {{ $section['eyebrow']??'THE LUXURY LOOK' }}</span><h2>{{ $section['heading']??'' }}</h2>
     @if(!empty($section['body']))<div class="x-prose">{{ $section['body'] }}</div>@endif
     @if(!empty($section['cta_text']) && !empty($section['cta_url']))<a class="x-underlink" href="{{ $section['cta_url'] }}">{{ $section['cta_text'] }} ↗</a>@endif</div>
   @if(!empty($section['image_url']) && empty($section['youtube_url']))<div class="x-media x-media--landscape"><img loading="lazy" width="960" height="720" src="{{ $section['image_url'] }}" alt="{{ $section['heading']??'Editorial photograph' }}"></div>@endif
   @php $inlineInfo=\App\Models\StudioVideo::sourceInfo($section['youtube_url']??null); @endphp
   @if($inlineInfo)
      <div class="x-film-feature__visual"><img loading="lazy" width="1280" height="720" src="{{ $section['image_url']??(($inlineInfo['provider']==='youtube'?'https://i.ytimg.com/vi/'.$inlineInfo['id'].'/hqdefault.jpg':asset('media/atelier-motion-poster.jpg'))) }}" alt="Video poster for {{ $section['heading']??'The Luxury Look' }}">
       <button type="button" class="x-film-cta" data-video-url="{{ $section['youtube_url'] }}" data-video-title="{{ $section['heading']??'The Luxury Look video' }}"><span class="x-play-icon">▶</span> Watch film</button></div>
   @endif
  </article>
 @endforeach
</section>
@endif
@php $heroVideoInfo=\App\Models\StudioVideo::sourceInfo($page->youtube_url); @endphp
@if($heroVideoInfo)
<section class="x-film-feature x-wrap" aria-label="Page video"><div class="x-film-feature__copy"><span class="x-eyebrow">THE LUXURY LOOK / ON FILM</span><h2>A closer look<br><em>at the work.</em></h2><p>Choose play to open this studio video.</p></div><div class="x-film-feature__visual"><img src="{{ $page->hero_video_poster ?: (($heroVideoInfo['provider']==='youtube'?'https://i.ytimg.com/vi/'.$heroVideoInfo['id'].'/hqdefault.jpg':asset('media/atelier-motion-poster.jpg'))) }}" width="1280" height="720" loading="lazy" alt="Video cover"><button type="button" class="x-film-cta" data-video-url="{{ $page->youtube_url }}" data-video-title="{{ $page->title }}"><span class="x-play-icon">▶</span> Play film</button></div></section>
@endif
<section class="x-next-cta x-wrap x-section"><div><span class="x-eyebrow">YOUR NEXT CHAPTER</span><h2>Every great project<br><em>begins somewhere.</em></h2></div><div><p>Whether you have a clear plan or an idea in progress, we'd love to understand the space you're considering.</p><a class="x-pill" href="{{ route('contact') }}">Make an inquiry <span>↗</span></a></div></section>
@endsection
