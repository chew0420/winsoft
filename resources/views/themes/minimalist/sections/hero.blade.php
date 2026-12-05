@php
    $hasImage = $heroImage && is_file(public_path($heroImage));
@endphp

<section class="ml-hero" @if($sectionId !== null) data-section-id="{{ $sectionId }}" @endif>
    <div class="ml-hero-content ml-container">
        <span class="ml-eyebrow">THE ESSENTIAL COLLECTION</span>
        <h1>{{ $heroTitle }}</h1>
        <p>{{ $heroSubtitle }}</p>

        @if($buttonText && $buttonUrl && $buttonUrl !== '#')
            <a href="{{ url($buttonUrl) }}" class="ml-outline-btn">{{ $buttonText }} <i class="fas fa-arrow-right"></i></a>
        @endif
    </div>

    <div class="ml-hero-image">
        @if($hasImage)
            <img src="{{ asset($heroImage) }}" alt="{{ $heroTitle }}">
        @else
            <div class="ml-hero-placeholder"><i class="fas fa-laptop"></i></div>
        @endif
    </div>
</section>