@php
    $shopUrl = $userType === 'customer' ? '/customer/shop' : '/shop';
@endphp

<section class="ml-section ml-categories-section" @if($sectionId !== null) data-section-id="{{ $sectionId }}" @endif>
    <div class="ml-container">
        <div class="ml-section-heading">
            <span class="ml-eyebrow">FIND YOUR ESSENTIALS</span>
            <h2>{{ $sectionTitle }}</h2>
        </div>

        <div class="ml-category-grid">
            @forelse($sectionCategories as $category)
                <a href="{{ url($shopUrl).'?'.http_build_query(['category' => $category->name]) }}" class="ml-category-card">
                    <span class="ml-category-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <i class="fas fa-layer-group ml-category-icon"></i>
                    <div class="ml-category-content">
                        <h3>{{ $category->name }}</h3>
                        <span>Discover More <i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>
            @empty
                <div class="ml-empty-state">
                    <h3>No collections available.</h3>
                </div>
            @endforelse
        </div>
    </div>
</section>