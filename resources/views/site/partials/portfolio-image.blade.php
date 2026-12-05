@php
    $variant=\App\Support\PortfolioImage::sources($source??null,$preferred??960);
    $eager=$eager??false;
@endphp
@if($variant['src'])
<img data-portfolio-image src="{{ $variant['src'] }}" @if($variant['srcset']) srcset="{{ $variant['srcset'] }}" sizes="{{ $sizes??'(max-width:700px) 100vw, (max-width:1050px) 50vw, 33vw' }}" @endif
    data-original-src="{{ $variant['original'] }}" width="{{ $width??960 }}" height="{{ $height??720 }}" alt="{{ $alt??'' }}" loading="{{ $eager?'eager':'lazy' }}" decoding="async" @if($eager) fetchpriority="high" @endif>
@else
<span class="tll-portfolio-unavailable">Photograph not available</span>
@endif
