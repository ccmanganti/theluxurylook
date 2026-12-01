@extends('layouts.site')
@section('content')
<section class="tll-utility-page x-wrap x-section"><span class="x-eyebrow">SEARCH THE LUXURY LOOK</span><h1>Find your<br><em>inspiration.</em></h1><form method="get" action="{{ route('search') }}"><label for="tll-site-search">Search projects and stories</label><input id="tll-site-search" type="search" name="q" value="{{ $term }}" maxlength="100" placeholder="Project or service name"><button class="x-pill" type="submit">Search ↗</button></form></section>
<section class="container-wide section-space"><div class="work-grid work-grid--related">@foreach($projects as $project)@include('site.partials.project-card',['project'=>$project])@endforeach</div><div class="journal-grid">@foreach($posts as $post)<a class="journal-card" href="{{ route('post.show',$post->slug) }}"><h2>{{ $post->title }}</h2></a>@endforeach</div>@if($projects->isEmpty() && $posts->isEmpty() && $term)<p>No matching pages were found.</p>@endif</section>
@endsection
