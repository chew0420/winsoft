@if($activeTheme === 'corporate')
    @include('themes.corporate.homePageContent', ['userType' => 'customer'])
@elseif($activeTheme === 'minimalist')
    @include('themes.minimalist.homePageContent', ['userType' => 'customer'])
@else

<main class="vh-page">
    @if($page)
        @forelse($sections as $section)
            {!! $section->render('customer') !!}
        @empty
            <section class="vh-empty-home">
                <div class="vh-empty-icon"><i class="fas fa-store"></i></div>
                <h1>Welcome to {{ $websiteSettings->website_name }}</h1>
                <p>Explore our products and discover the right technology for your needs.</p>
                <a href="{{ url('/customer/shop') }}" class="vh-primary-btn"><i class="fas fa-shopping-bag"></i> Explore Products</a>
            </section>
        @endforelse
    @else
        {{-- Fallback Hero Section --}}
        <section class="vh-fallback-hero" @if(is_file(public_path('img/banner.jpg'))) style="background-image: linear-gradient(90deg, rgba(15,23,42,0.95), rgba(15,23,42,0.45)), url('{{ asset('img/banner.jpg') }}');" @endif>
            <div class="vh-container">
                <div class="vh-hero-content">
                    <span class="vh-eyebrow">WELCOME TO {{ strtoupper($websiteSettings->website_name) }}</span>
                    <h1>Your Technology.<br>Our Expertise.</h1>
                    <p>Discover quality IT products, reliable computer accessories and professional technical services.</p>

                    <div class="vh-hero-actions">
                        <a href="{{ url('/customer/shop') }}" class="vh-primary-btn"><i class="fas fa-shopping-bag"></i> Shop Now</a>
                        <a href="{{ url('/customer/service') }}" class="vh-secondary-btn"><i class="fas fa-screwdriver-wrench"></i> Book a Service</a>
                    </div>
                </div>
            </div>
        </section>

        {{-- Fallback Products --}}
        <section class="vh-section">
            <div class="vh-container">
                <div class="vh-section-header">
                    <div>
                        <span class="vh-section-eyebrow">OUR PRODUCTS</span>
                        <h2>Latest Products</h2>
                        <p>Explore our latest technology and computer accessories.</p>
                    </div>

                    <a href="{{ url('/customer/shop') }}" class="vh-view-all">View All Products <i class="fas fa-arrow-right"></i></a>
                </div>

                <div class="vh-product-grid">
                    @forelse($products as $product)
                        <a href="{{ url('/customer/product/'.$product->product_id) }}" class="vh-product-card">
                            <div class="vh-product-image">
                                @if($product->image && is_file(public_path($product->image)))
                                    <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" loading="lazy">
                                @else
                                    <i class="fas fa-image"></i>
                                @endif

                                <span class="vh-stock-badge {{ $product->stock_quantity > 0 ? 'vh-in-stock' : 'vh-out-of-stock' }}">
                                    {{ $product->stock_quantity > 0 ? 'In Stock' : 'Out of Stock' }}
                                </span>
                            </div>

                            <div class="vh-product-body">
                                <h3>{{ $product->name }}</h3>
                                <p>{{ \Illuminate\Support\Str::limit(strip_tags($product->description ?? ''), 75) }}</p>
                                <div class="vh-product-bottom">
                                    <strong>RM {{ number_format($product->price, 2) }}</strong>
                                    <span><i class="fas fa-arrow-right"></i></span>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="vh-empty-grid">
                            <i class="fas fa-box-open"></i>
                            <h3>No products available</h3>
                            <p>Please check back again later.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Fallback Categories --}}
        <section class="vh-section vh-category-section">
            <div class="vh-container">
                <div class="vh-section-header">
                    <div>
                        <span class="vh-section-eyebrow">FIND WHAT YOU NEED</span>
                        <h2>Shop by Category</h2>
                        <p>Browse products according to your needs.</p>
                    </div>
                </div>

                <div class="vh-category-grid">
                    @forelse($categories as $category)
                        <a href="{{ url('/customer/shop').'?'.http_build_query(['category' => $category->name]) }}" class="vh-category-card">
                            <div class="vh-category-icon"><i class="fas fa-layer-group"></i></div>
                            <h3>{{ $category->name }}</h3>
                            <span>Explore Products <i class="fas fa-arrow-right"></i></span>
                        </a>
                    @empty
                        <div class="vh-empty-grid">
                            <i class="fas fa-layer-group"></i>
                            <h3>No categories available</h3>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
    @endif
</main>
@endif