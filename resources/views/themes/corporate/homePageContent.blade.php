@php
    $isCustomer = $userType === 'customer';
    $shopUrl = $isCustomer ? '/customer/shop' : '/shop';
    $serviceUrl = $isCustomer ? '/customer/service' : '/login';
    $contactUrl = $isCustomer ? '/customer/contactUs' : '/contactUs';
@endphp

<main class="cp-home">

    @if($page)
        @forelse($sections as $section)
            {!! $section->render($userType, 'corporate') !!}
        @empty
            <section class="cp-empty-state">
                <i class="fas fa-store"></i>
                <h1>Welcome to {{ $websiteSettings->website_name }}</h1>
                <p>Explore our technology products and professional services.</p>
                <a href="{{ url($shopUrl) }}" class="cp-primary-btn">Explore Products <i class="fas fa-arrow-right"></i></a>
            </section>
        @endforelse
    @else
        @include('themes.corporate.sections.hero', [
            'sectionId' => null,
            'heroTitle' => 'Technology that moves your business forward.',
            'heroSubtitle' => 'Discover reliable products, professional expertise and tailored IT solutions.',
            'heroImage' => 'img/banner.jpg',
            'buttonText' => 'Explore Our Solutions',
            'buttonUrl' => $shopUrl
        ])

        @include('themes.corporate.sections.products', [
            'sectionId' => null,
            'sectionTitle' => 'Solutions for your business',
            'sectionProducts' => $products,
            'isFeatured' => false
        ])

        @include('themes.corporate.sections.categories', [
            'sectionId' => null,
            'sectionTitle' => 'Explore Our Solutions',
            'sectionCategories' => $categories
        ])
    @endif

    <section class="cp-contact-cta">
        <div class="cp-container cp-contact-cta-inner">
            <div>
                <span class="cp-eyebrow">LET'S WORK TOGETHER</span>
                <h2>Your business. Our expertise.</h2>
                <p>Explore our services or get in touch with our team.</p>
            </div>

            <a href="{{ url($contactUrl) }}" class="cp-light-btn">Contact Our Team <i class="fas fa-arrow-right"></i></a>
        </div>
    </section>
</main>