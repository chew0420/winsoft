@if($bannerImage && is_file(public_path($bannerImage)))
    <section class="cp-banner-section" data-section-id="{{ $sectionId }}">
        <div class="cp-container">
            @if($bannerUrl && $bannerUrl !== '#')
                <a href="{{ url($bannerUrl) }}">
                    <img src="{{ asset($bannerImage) }}" alt="{{ $bannerAlt }}" loading="lazy">
                </a>
            @else
                <img src="{{ asset($bannerImage) }}" alt="{{ $bannerAlt }}" loading="lazy">
            @endif
        </div>
    </section>
@endif