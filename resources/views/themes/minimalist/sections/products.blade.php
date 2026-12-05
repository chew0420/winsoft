@php
    $shopUrl = $userType === 'customer' ? '/customer/shop' : '/shop';
    $productBaseUrl = $userType === 'customer' ? '/customer/product/' : '/product/';
@endphp

<section class="ml-section ml-products-section {{ $isFeatured ? 'ml-featured-section' : '' }}" @if($sectionId !== null) data-section-id="{{ $sectionId }}" @endif>
    <div class="ml-container">
        <div class="ml-section-heading">
            <span class="ml-eyebrow">{{ $isFeatured ? 'HANDPICKED FOR YOU' : 'DISCOVER THE ESSENTIALS' }}</span>
            <h2>{{ $sectionTitle }}</h2>
            <p>Explore thoughtfully selected technology for your everyday needs.</p>
        </div>

        <div class="ml-product-grid">
            @forelse($sectionProducts as $product)
                <article class="ml-product-card">
                    <a href="{{ url($productBaseUrl.$product->product_id) }}" class="ml-product-image" aria-label="View {{ $product->name }}">
                        @if($product->image && is_file(public_path($product->image)))
                            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" loading="lazy">
                        @else
                            <i class="far fa-image ml-image-placeholder"></i>
                        @endif

                        @if($product->stock_quantity <= 0)
                            <span class="ml-product-badge ml-sold-out">Sold Out</span>
                        @elseif($isFeatured)
                            <span class="ml-product-badge">Selected</span>
                        @endif

                        <span class="ml-product-discover">Explore Product <i class="fas fa-arrow-right"></i></span>
                    </a>

                    <div class="ml-product-content">
                        <h3><a href="{{ url($productBaseUrl.$product->product_id) }}">{{ $product->name }}</a></h3>
                        <span class="ml-product-price">RM {{ number_format($product->price, 2) }}</span>
                    </div>
                </article>
            @empty
                <div class="ml-empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>Our collection is coming soon.</h3>
                    <p>Please check back again later.</p>
                </div>
            @endforelse
        </div>

        <div class="ml-section-bottom">
            <a href="{{ url($shopUrl) }}" class="ml-outline-btn">View the Collection <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
</section>