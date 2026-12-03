@php
    $shopUrl = $userType === 'customer' ? '/customer/shop' : '/shop';
    $productBaseUrl = $userType === 'customer' ? '/customer/product/' : '/product/';
@endphp

<section class="cp-section cp-products-section" @if($sectionId !== null) data-section-id="{{ $sectionId }}" @endif>
    <div class="cp-container">
        <div class="cp-section-heading">
            <div>
                <span class="cp-eyebrow">{{ $isFeatured ? 'SELECTED PRODUCTS' : 'OUR PRODUCT RANGE' }}</span>
                <h2>{{ $sectionTitle }}</h2>
                <p>Discover technology solutions for your everyday and business needs.</p>
            </div>

            <a href="{{ url($shopUrl) }}" class="cp-text-link">View All Products <i class="fas fa-arrow-right"></i></a>
        </div>

        <div class="cp-product-grid">
            @forelse($sectionProducts as $product)
                <article class="cp-product-card">
                    <a href="{{ url($productBaseUrl.$product->product_id) }}" class="cp-product-image">
                        @if($product->image && is_file(public_path($product->image)))
                            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" loading="lazy">
                        @else
                            <i class="fas fa-image"></i>
                        @endif
                    </a>

                    <div class="cp-product-content">
                        <span class="cp-product-label">{{ $isFeatured ? 'FEATURED PRODUCT' : 'TECHNOLOGY SOLUTIONS' }}</span>

                        <h3><a href="{{ url($productBaseUrl.$product->product_id) }}">{{ $product->name }}</a></h3>

                        <p>{{ \Illuminate\Support\Str::limit(strip_tags($product->description ?? ''), 100) }}</p>

                        <div class="cp-product-stock {{ $product->stock_quantity > 0 ? 'cp-stock-in' : 'cp-stock-out' }}">
                            <i class="fas fa-circle"></i> {{ $product->stock_quantity > 0 ? 'In Stock' : 'Out of Stock' }}
                        </div>

                        <div class="cp-product-bottom">
                            <strong>RM {{ number_format($product->price, 2) }}</strong>
                            <a href="{{ url($productBaseUrl.$product->product_id) }}" class="cp-text-link">View Details <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="cp-empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>No products available</h3>
                    <p>Please check back again later.</p>
                </div>
            @endforelse
        </div>
    </div>
</section>