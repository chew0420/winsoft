<div class="section-wrapper section-hero ctb-section" data-section-id="{{ $sectionId }}">
    <div class="hero-banner ctb-hero ws-hero-host-bg">
        @include('shared.heroCarousel', ['carouselVariant' => 'background'])
        <div class="container ctb-container">
            <div class="ctb-hero-content">
                <h1>{{ $heroTitle }}</h1>
                <p>{{ $heroSubtitle }}</p>
                @if($buttonText && $buttonUrl)
                    <a href="{{ $buttonUrl }}" class="btn ctb-hero-btn">{{ $buttonText }}</a>
                @endif
            </div>
        </div>
    </div>
</div>
