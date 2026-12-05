@if($bannerImage && is_file(public_path($bannerImage)))
    <section class="ml-banner-section" data-section-id="{{ $sectionId }}">
        <div class="ml-container">
            @if($bannerUrl && $bannerUrl !== '#')
                <a href="{{ url($bannerUrl) }}" class="ml-banner-link">
                    <img src="{{ asset($bannerImage) }}" alt="{{ $bannerAlt }}" loading="lazy">
                    <span class="ml-banner-discover">Discover More <i class="fas fa-arrow-right"></i></span>
                </a>
            @else
                <img src="{{ asset($bannerImage) }}" alt="{{ $bannerAlt }}" loading="lazy">
            @endif
        </div>
    </section>
@endif