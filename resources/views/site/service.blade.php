@extends('layouts.site')
@php
    $n = $service->sort_order % 3;
    $parts = preg_split('/(?=^## )/m', trim($service->body ?? ''), -1, PREG_SPLIT_NO_EMPTY);
    $relatedLinks = [
        'interior-design' => ['design','Explore full-service design'],
        'interior-styling' => ['design','Explore residential design'],
        'luxury-residential-staging' => ['staging','Explore luxury home staging'],
        'commercial-staging' => ['builders','Explore builder and agent services'],
        'airbnb-staging' => ['collection','Explore curated furnishings'],
        'corporate-branding' => ['portfolio.index','Explore our portfolio'],
    ];
    $relatedLink = $relatedLinks[$service->slug] ?? ['services','Explore our services'];
@endphp
@section('content')
<article class="tll-service-seo">
<section class="x-service-feature x-service-feature--{{ $n }} x-wrap">
    <div class="x-service-feature-copy">
        <span class="x-eyebrow">THE LUXURY LOOK / SCOTTSDALE, ARIZONA</span>
        <h1>{{ $service->title }}</h1>
        <p class="x-lead">{{ $service->summary }}</p>
        <div class="x-actions"><a href="{{ route('contact') }}?service={{ urlencode($service->title) }}" class="x-pill">Discuss Your Project <span>↗</span></a><a href="#service-details" class="x-underlink">Explore the service ↓</a></div>
    </div>
    @if($service->hero_url)<div class="x-service-feature-img x-media x-media--{{ $n===1?'portrait':'landscape' }}"><img src="{{ $service->hero_url }}" fetchpriority="high" width="1100" height="850" alt="{{ $service->seo_image_alt ?: $service->title.' design inspiration' }}"></div>@endif
</section>
<nav class="tll-service-index x-wrap" aria-label="On this page">
    <a href="{{ route('services') }}">All services ↗</a><a href="#service-details">The details ↓</a>
    @if(str_contains($service->body ?? '', '## Frequently asked questions'))<a href="#service-faq">Questions ↓</a>@endif
    @if(isset($projects) && $projects->isNotEmpty())<a href="#service-work">Selected work ↓</a>@endif
</nav>
<div id="service-details" class="x-wrap tll-service-editorial">
    @foreach($parts as $part)
        @php
            $section = trim($part);
            $hasHeading = str_starts_with($section,'## ');
            [$heading,$content] = $hasHeading ? array_pad(explode("\n",substr($section,3),2),2,'') : ['The service',$section];
            $isFaq = trim($heading) === 'Frequently asked questions';
        @endphp
        <section class="tll-service-block{{ $isFaq ? ' tll-service-faq' : '' }}" @if($isFaq)id="service-faq"@endif>
            <div><span class="x-eyebrow">{{ sprintf('%02d',$loop->iteration) }} / {{ $isFaq ? 'GOOD TO KNOW' : 'THE DETAILS' }}</span><h2>{{ $heading }}</h2></div>
            <div class="x-prose tll-service-copy">{!! \Illuminate\Support\Str::markdown(trim($content),['html_input'=>'strip','allow_unsafe_links'=>false]) !!}</div>
        </section>
    @endforeach
</div>
<section class="tll-service-proof x-wrap" aria-label="About the studio">
    <div><span class="x-eyebrow">THE STUDIO</span><h2>Design with intention.</h2><p>Founded by Kristine Vowles in 2013, The Luxury Look brings design and real estate experience to the spaces we help shape.</p></div>
    <div><a class="x-underlink" href="{{ url('/about') }}">Meet our founder ↗</a><a class="x-underlink" href="{{ url('/awards') }}">Awards and recognition ↗</a><a class="x-underlink" href="{{ route($relatedLink[0]) }}">{{ $relatedLink[1] }} ↗</a>@if($service->slug==='luxury-residential-staging')<a class="x-underlink" href="{{ url('/blog/from-drab-to-market-ready---a-living-room-reinvented') }}">Read the Cave Creek staging story ↗</a>@endif</div>
</section>
@if(isset($projects) && $projects->isNotEmpty())<section id="service-work" class="x-related x-wrap x-section"><div class="x-heading"><div><span class="x-eyebrow">THE PORTFOLIO</span><h2>Work in focus.</h2></div><a href="{{ route('portfolio.index') }}" class="x-underlink">The complete portfolio ↗</a></div><div class="x-related-grid">@foreach($projects as $i=>$project)@include('site.partials.experience-card',['project'=>$project,'ratio'=>($i===1?'portrait':'landscape')])@endforeach</div></section>@endif
<section class="x-next-cta x-wrap x-section"><div><span class="x-eyebrow">YOUR NEXT CHAPTER</span><h2>Let's talk about<br><em>your space.</em></h2></div><div><p>Tell us about your property, goals and timing. Consultations are by appointment with our Scottsdale studio.</p><a class="x-pill" href="{{ route('contact') }}?service={{ urlencode($service->title) }}">Request a Consultation <span>↗</span></a><p><a href="tel:+16025786707" class="x-underlink">+1 (602) 578-6707</a></p></div></section>
</article>
@endsection
