@php
    $paths = array_values(array_filter($heroImages ?? [$heroImage ?? 'img/banner.jpg'], fn($path) => is_string($path) && trim($path) !== ''));
    $paths = array_slice($paths ?: ['img/banner.jpg'], 0, 6);
    $count = count($paths);
    $delay = max(3000, min((int)($heroInterval ?? 5000), 15000));
    $autoplay = (bool)($heroAutoplay ?? true);
    $variant = ($carouselVariant ?? 'media') === 'background' ? 'background' : 'media';
    $displayPaths = $count > 1 ? array_merge($paths, [$paths[0]]) : $paths;
@endphp
@once
    <link rel="stylesheet" href="{{ $versionedAsset('css/hero-carousel.css') }}" data-ws-hero-asset>
    @unless(request()->routeIs('superadmin.previewHomepage'))
        <script src="{{ $versionedAsset('js/hero-carousel.js') }}" defer data-ws-hero-asset></script>
    @endunless
@endonce
<div class="ws-hero-carousel ws-hero-{{ $variant }}" data-ws-hero data-count="{{ $count }}" data-interval="{{ $delay }}" data-autoplay="{{ $autoplay ? '1' : '0' }}" style="--ws-cycle: {{ $delay * $count }}ms;">
    <div class="ws-hero-track" aria-hidden="true">
        @foreach($displayPaths as $image)
            <div class="ws-hero-slide">
                @if(is_file(public_path($image)))
                    <img src="{{ asset($image) }}" alt="" @if($loop->first) fetchpriority="high" @else loading="eager" @endif draggable="false">
                @endif
            </div>
        @endforeach
    </div>
    @if($count > 1)
        <div class="ws-hero-controls" role="group" aria-label="Banner slideshow controls">
            <button class="ws-hero-control" type="button" data-hero-action="prev" aria-label="Previous banner"><span aria-hidden="true">‹</span></button>
            <div class="ws-hero-dots">
                @foreach($paths as $image)
                    <button class="ws-hero-dot" type="button" data-hero-index="{{ $loop->index }}" aria-label="Show banner {{ $loop->iteration }}" @if($loop->first) aria-current="true" @endif></button>
                @endforeach
            </div>
            <button class="ws-hero-control" type="button" data-hero-action="next" aria-label="Next banner"><span aria-hidden="true">›</span></button>
            @if($autoplay)
                <button class="ws-hero-control ws-hero-toggle" type="button" data-hero-action="toggle" aria-label="Pause slideshow"><span aria-hidden="true">Ⅱ</span></button>
            @endif
        </div>
    @endif
</div>
