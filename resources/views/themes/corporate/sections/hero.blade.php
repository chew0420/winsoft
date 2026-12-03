@php
    $heroImageExists = $heroImage && is_file(public_path($heroImage));
    $serviceUrl = $userType === 'customer' ? '/customer/service' : '/login';
    $shopUrl = $userType === 'customer' ? '/customer/shop' : '/shop';
    $contactUrl = $userType === 'customer' ? '/customer/contactUs' : '/contactUs';
@endphp

<section class="cp-hero" @if($sectionId !== null) data-section-id="{{ $sectionId }}" @endif>
    <div class="cp-hero-layout">
        <div class="cp-hero-content">
            <span class="cp-eyebrow">EMPOWERING YOUR BUSINESS</span>
            <h1>{{ $heroTitle }}</h1>
            <p>{{ $heroSubtitle }}</p>

            <div class="cp-hero-actions">
                @if($buttonText && $buttonUrl)
                    <a href="{{ url($buttonUrl) }}" class="cp-primary-btn">{{ $buttonText }} <i class="fas fa-arrow-right"></i></a>
                @endif

                <a href="{{ url($serviceUrl) }}" class="cp-outline-btn">Our Services</a>
            </div>
        </div>

        <div class="cp-hero-image">
            @if($heroImageExists)
                <img src="{{ asset($heroImage) }}" alt="{{ $heroTitle }}">
            @else
                <div class="cp-hero-placeholder">
                    <i class="fas fa-building"></i>
                    <i class="fas fa-desktop"></i>
                </div>
            @endif
        </div>
    </div>

    <div class="cp-service-strip">
        <a href="{{ url($shopUrl) }}" class="cp-service-item">
            <i class="fas fa-laptop"></i>
            <div><strong>Technology Products</strong><span>Explore our catalogue</span></div>
        </a>

        <a href="{{ url($serviceUrl) }}" class="cp-service-item">
            <i class="fas fa-headset"></i>
            <div><strong>Technical Services</strong><span>Discover our services</span></div>
        </a>

        <a href="{{ url($contactUrl) }}" class="cp-service-item">
            <i class="fas fa-handshake"></i>
            <div><strong>Business Enquiries</strong><span>Connect with our team</span></div>
        </a>
    </div>
</section>