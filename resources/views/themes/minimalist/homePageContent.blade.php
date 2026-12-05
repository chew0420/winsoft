@php
    $isCustomer = $userType === 'customer';
    $shopUrl = $isCustomer ? '/customer/shop' : '/shop';
    $serviceUrl = $isCustomer ? '/customer/service' : '/login';
    $contactUrl = $isCustomer ? '/customer/contactUs' : '/contactUs';
@endphp

<main class="ml-home">
    @if($page)
        @forelse($sections as $section)
            {!! $section->render($userType, 'minimalist') !!}
        @empty
            <section class="ml-empty-state">
                <span class="ml-eyebrow">WELCOME</span>
                <h1>{{ $websiteSettings->website_name }}</h1>
                <p>Discover technology for everyday excellence.</p>
                <a href="{{ url($shopUrl) }}" class="ml-primary-btn">Explore the Collection <i class="fas fa-arrow-right"></i></a>
            </section>
        @endforelse
    @else
        @include('themes.minimalist.sections.hero', [
            'sectionId' => null,
            'heroTitle' => 'Designed for everyday excellence.',
            'heroSubtitle' => 'Quality technology, considered design.',
            'heroImage' => 'img/banner.jpg',
            'buttonText' => 'Discover the Collection',
            'buttonUrl' => $shopUrl
        ])

        @include('themes.minimalist.sections.products', [
            'sectionId' => null,
            'sectionTitle' => 'The Collection',
            'sectionProducts' => $products,
            'isFeatured' => false
        ])

        @include('themes.minimalist.sections.categories', [
            'sectionId' => null,
            'sectionTitle' => 'Explore by Category',
            'sectionCategories' => $categories
        ])
    @endif

    <section class="ml-service-cta">
        <div class="ml-container">
            <span class="ml-eyebrow">HERE FOR YOU</span>
            <h2>More than just technology.</h2>
            <p>Personalised support and professional technical services.</p>

            <div class="ml-cta-actions">
                <a href="{{ url($serviceUrl) }}" class="ml-primary-btn">Explore Our Services <i class="fas fa-arrow-right"></i></a>
                <a href="{{ url($contactUrl) }}" class="ml-outline-btn">Get in Touch</a>
            </div>
        </div>
    </section>
</main>