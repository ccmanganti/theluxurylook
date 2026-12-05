<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#eceae5">
<title>{{ $seo['title'] ?? 'The Luxury Look | Interior Design Studio' }}</title>
<meta name="description" content="{{ $seo['description'] ?? 'Distinctive interiors, curated sourcing and design expertise.' }}">
<link rel="canonical" href="{{ $seo['canonical'] ?? 'https://'.config('site.canonical_host').'/' }}">
@if(!empty($seo['location']))<meta name="geo.placename" content="{{ $seo['location'] }}">@if(str_contains($seo['location'],'Arizona'))<meta name="geo.region" content="US-AZ">@endif @endif
@if(!config('site.launch_ready') || ($seo['noindex'] ?? false))<meta name="robots" content="noindex,nofollow,noarchive">@else<meta name="robots" content="index,follow,max-image-preview:large">@endif
<meta property="og:site_name" content="The Luxury Look">
<meta property="og:title" content="{{ $seo['title'] ?? 'The Luxury Look' }}">
<meta property="og:description" content="{{ $seo['description'] ?? '' }}">
<meta property="og:url" content="{{ $seo['canonical'] ?? 'https://'.config('site.canonical_host').'/' }}">
<meta property="og:type" content="{{ ($seo['type'] ?? '')==='article' ? 'article' : 'website' }}">@if(!empty($seo['image']))<meta property="og:image" content="{{ $seo['image'] }}">@endif
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="{{ $seo['title'] ?? 'The Luxury Look' }}"><meta name="twitter:description" content="{{ $seo['description'] ?? '' }}">@if(!empty($seo['image']))<meta name="twitter:image" content="{{ $seo['image'] }}">@endif
@if(config('site.google_site_verification'))<meta name="google-site-verification" content="{{ config('site.google_site_verification') }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ \App\Support\SiteAssets::url('site.css') }}"><link rel="stylesheet" href="{{ \App\Support\SiteAssets::url('editorial.css') }}"><link rel="stylesheet" href="{{ \App\Support\SiteAssets::url('revamp.css') }}"><link rel="stylesheet" href="{{ \App\Support\SiteAssets::url('experience.css') }}"><link rel="stylesheet" href="{{ \App\Support\SiteAssets::url('media-stable.css') }}"><link rel="stylesheet" href="{{ \App\Support\SiteAssets::url('founder.css') }}"><link rel="stylesheet" href="{{ \App\Support\SiteAssets::url('revamp8.css') }}"><link rel="stylesheet" href="{{ \App\Support\SiteAssets::url('grand-edition.css') }}"><link rel="stylesheet" href="{{ \App\Support\SiteAssets::url('journal.css') }}"><link rel="stylesheet" href="{{ \App\Support\SiteAssets::url('portfolio-search.css') }}">
<link rel="stylesheet" href="{{ \App\Support\SiteAssets::url('interface.css') }}"><script defer src="{{ \App\Support\SiteAssets::url('site.js') }}"></script><script defer src="{{ \App\Support\SiteAssets::url('journal.js') }}"></script><script defer src="{{ \App\Support\SiteAssets::url('revamp.js') }}"></script><script defer src="{{ \App\Support\SiteAssets::url('experience.js') }}"></script><script defer src="{{ \App\Support\SiteAssets::url('media-stable.js') }}"></script>
<link rel="stylesheet" href="{{ \App\Support\SiteAssets::url('portfolio-edition.css') }}"><script defer src="{{ \App\Support\SiteAssets::url('interface.js') }}"></script><script defer src="{{ \App\Support\SiteAssets::url('portfolio-edition.js') }}"></script>
@if(config('site.ga4_id') && config('site.launch_ready'))<script async src="https://www.googletagmanager.com/gtag/js?id={{ config('site.ga4_id') }}"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config',@json(config('site.ga4_id')));</script>@endif
@if(!empty($seo['jsonld']))<script type="application/ld+json">{!! json_encode($seo['jsonld'], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>@endif
<style id="tll-critical-navigation">{!! \App\Support\SiteAssets::criticalNavigation() !!}</style>
<meta name="tll-interface-release" content="{{ \App\Support\SiteAssets::release() }}">
</head>
<body class="x-site" data-interface-release="{{ \App\Support\SiteAssets::release() }}"><a class="skip-link" href="#main">Skip to content</a>

<header class="x-header masthead" id="top"><div class="x-topline x-wrap"><span>THE LUXURY LOOK &nbsp; / &nbsp; INTERIOR DESIGN HOUSE</span><a href="{{ route('contact') }}">PROJECT INQUIRIES <span aria-hidden="true">↗</span></a></div>
 <div class="x-nav-shell x-wrap"><a class="x-wordmark" href="{{ route('home') }}" aria-label="The Luxury Look home"><span>THE</span><b>LUXURY LOOK</b><small>DESIGN HOUSE</small></a>
 <a class="x-mobile-inquiry" href="{{ route('contact') }}" aria-label="Inquire about a project">Inquire</a>
 <button class="nav-toggle x-menu-toggle" type="button" aria-label="Open navigation" aria-controls="primary-nav" aria-expanded="false"><span></span><span></span></button>
 <nav id="primary-nav" class="primary-nav x-nav" aria-label="Primary navigation">
  <a href="{{ route('design') }}">Design</a><a href="{{ route('portfolio.index') }}">Portfolio</a><a href="{{ route('staging') }}">Home Staging</a><a href="{{ route('buying') }}">Buying Trips</a><a href="{{ route('collection') }}">Collection</a><a href="{{ route('blog') }}">Journal</a>
  <details class="x-more"><summary>Explore</summary><div class="x-more-panel">
    <a href="{{ route('services') }}">All Services</a><a href="{{ route('builders') }}">For Builders &amp; Agents</a><a href="{{ route('staging') }}">Luxury Home Staging</a><a href="{{ route('education') }}">Education</a><a href="{{ route('circle') }}">The Curated Circle</a><a href="{{ url('/about') }}">Meet Kristine</a><a href="{{ url('/the-studio') }}">Visit the Studio</a><a href="{{ url('/awards') }}">Awards &amp; Recognition</a>
  </div></details>
  <a class="x-nav-cta" href="{{ route('contact') }}">Work With Us <span aria-hidden="true">↗</span></a>
 </nav></div></header>
<main id="main">@yield('content')
@if(in_array($seo['path']??'', ['/','/design','/home-staging','/builders-and-agents','/services','/contact','/the-studio'], true))
@include('site.partials.location-context')
@endif
</main><nav class="seo-breadcrumbs x-wrap" aria-label="Breadcrumb">@foreach(($seo['breadcrumbs'] ?? []) as $item)<a href="{{ $item['url'] }}">{{ $item['name'] }}</a>@if(!$loop->last)<span aria-hidden="true">/</span>@endif @endforeach</nav>
<footer class="x-footer"><div class="x-footer-top x-wrap"><span class="x-eyebrow">A NEW CHAPTER STARTS HERE</span><div class="x-footer-hero"><h2>Ready for a home that<br><em>feels like yours?</em></h2><a class="x-pill x-pill--light" href="{{ route('contact') }}">Begin Your Project <span>↗</span></a></div></div><div class="x-footer-bottom x-wrap"><div><a class="x-footer-logo" href="{{ route('home') }}">THE LUXURY LOOK</a><p>Design with intention. Furnished for living.</p></div><nav aria-label="Footer"><a href="{{ route('services') }}">Services</a><a href="{{ route('portfolio.index') }}">Portfolio</a><a href="{{ route('buying') }}">Buying Trips</a><a href="{{ route('education') }}">Education</a><a href="{{ route('contact') }}">Work with us</a></nav><div><p>4343 N Scottsdale Rd, Suite 150<br>Scottsdale, AZ 85251</p><a href="mailto:kristine@theluxurylook.com">kristine@theluxurylook.com</a><a href="tel:+16025786707">+1 (602) 578-6707</a></div></div><div class="x-footer-legal x-wrap"><small>© {{ date('Y') }} The Luxury Look</small><a href="#top">Back to top ↑</a></div></footer>
</body></html>
