@php
    $shopUrl = $userType === 'customer' ? '/customer/shop' : '/shop';
@endphp

<section class="cp-section cp-categories-section" @if($sectionId !== null) data-section-id="{{ $sectionId }}" @endif>
    <div class="cp-container">
        <div class="cp-section-heading">
            <div>
                <span class="cp-eyebrow">FIND THE RIGHT SOLUTION</span>
                <h2>{{ $sectionTitle }}</h2>
                <p>Explore our products by category.</p>
            </div>
        </div>

        <div class="cp-category-grid">
            @forelse($sectionCategories as $category)
                <a href="{{ url($shopUrl).'?'.http_build_query(['category' => $category->name]) }}" class="cp-category-card">
                    <div class="cp-category-icon"><i class="fas fa-layer-group"></i></div>
                    <div>
                        <h3>{{ $category->name }}</h3>
                        <span>Explore Products</span>
                    </div>
                    <i class="fas fa-arrow-right cp-category-arrow"></i>
                </a>
            @empty
                <div class="cp-empty-state">
                    <i class="fas fa-layer-group"></i>
                    <h3>No categories available</h3>
                </div>
            @endforelse
        </div>
    </div>
</section>