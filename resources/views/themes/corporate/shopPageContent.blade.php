@php
    $isCustomer = $userType === 'customer';
    $homeUrl = $isCustomer ? '/customerHomePage' : '/';
    $shopUrl = $isCustomer ? '/customer/shop' : '/shop';
    $productBaseUrl = $isCustomer ? '/customer/product/' : '/product/';

    $sortOptions = [
        'latest' => 'Latest Products',
        'price_asc' => 'Price: Low to High',
        'price_desc' => 'Price: High to Low',
        'name_asc' => 'Name: A to Z',
        'name_desc' => 'Name: Z to A'
    ];

    $activeFilters = [];

    if($search !== '') {
        $activeFilters['search'] = 'Search: '.$search;
    }

    if($selected_category) {
        $activeFilters['category'] = $selected_category;
    }

    if($minPrice !== null) {
        $activeFilters['min_price'] = 'Min: RM '.number_format($minPrice, 2);
    }

    if($maxPrice !== null) {
        $activeFilters['max_price'] = 'Max: RM '.number_format($maxPrice, 2);
    }

    if($inStock) {
        $activeFilters['in_stock'] = 'In Stock Only';
    }

    $filterQuery = request()->only(['search', 'category', 'sort', 'min_price', 'max_price', 'in_stock']);
@endphp

<main class="cp-shop">

    {{-- Catalogue Banner --}}
    <section class="cp-shop-hero">
        <div class="cp-container">
            <div class="cp-shop-breadcrumb">
                <a href="{{ url($homeUrl) }}">Home</a>
                <i class="fas fa-chevron-right"></i>
                <span>Products</span>
            </div>

            <div class="cp-shop-hero-inner">
                <div>
                    <span class="cp-eyebrow">TECHNOLOGY & BUSINESS SOLUTIONS</span>
                    <h1>Product Catalogue</h1>
                    <p>Discover reliable technology products for your personal and professional needs.</p>
                </div>

                <div class="cp-shop-hero-visual">
                    <i class="fas fa-desktop"></i>
                    <i class="fas fa-laptop"></i>
                    <i class="fas fa-microchip"></i>
                </div>
            </div>
        </div>
    </section>

    <div class="cp-container cp-shop-content">

        {{-- Notifications --}}
        @if(session('success'))
            <div class="cp-shop-alert cp-alert-success" role="status">
                <i class="fas fa-circle-check"></i>
                <div>
                    <strong>Success</strong>
                    <p>{{ session('success') }}</p>
                </div>

                @if($isCustomer)
                    <a href="{{ url('/customer/cart') }}">View Cart <i class="fas fa-arrow-right"></i></a>
                @endif

                <button type="button" aria-label="Close notification" onclick="this.closest('.cp-shop-alert').remove()"><i class="fas fa-xmark"></i></button>
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div class="cp-shop-alert cp-alert-error" role="alert">
                <i class="fas fa-circle-exclamation"></i>
                <div>
                    <strong>Unable to complete action</strong>

                    @if(session('error'))
                        <p>{{ session('error') }}</p>
                    @endif

                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>

                <button type="button" aria-label="Close notification" onclick="this.closest('.cp-shop-alert').remove()"><i class="fas fa-xmark"></i></button>
            </div>
        @endif

        {{-- Search and Filter Panel --}}
        <form method="get" action="{{ url($shopUrl) }}" id="cpShopFilter" class="cp-filter-panel">

            <div class="cp-filter-heading">
                <div>
                    <h2><i class="fas fa-sliders"></i> Find Your Solution</h2>
                    <p>Search and refine our product catalogue.</p>
                </div>

                <a href="{{ url($shopUrl) }}" class="cp-reset-link"><i class="fas fa-rotate-left"></i> Reset Filters</a>
            </div>

            {{-- Search Row --}}
            <div class="cp-search-row">
                <div class="cp-search-field">
                    <i class="fas fa-magnifying-glass"></i>
                    <input type="search" name="search" value="{{ $search }}" maxlength="200" placeholder="Search by product name or keyword..." aria-label="Search products">
                </div>

                <button type="submit" class="cp-primary-btn"><i class="fas fa-search"></i> Search Catalogue</button>
            </div>

            {{-- Horizontal Filters --}}
            <div class="cp-filter-grid">
                <div class="cp-filter-field">
                    <label for="cpCategory">Product Category</label>
                    <select name="category" id="cpCategory">
                        <option value="">All Categories</option>

                        @foreach($categories as $category)
                            <option value="{{ $category->name }}" @selected($selected_category === $category->name)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="cp-filter-field">
                    <label for="cpMinPrice">Minimum Price (RM)</label>
                    <input type="number" name="min_price" id="cpMinPrice" value="{{ $minPrice }}" placeholder="0.00" min="0" step="0.01">
                </div>

                <div class="cp-filter-field">
                    <label for="cpMaxPrice">Maximum Price (RM)</label>
                    <input type="number" name="max_price" id="cpMaxPrice" value="{{ $maxPrice }}" placeholder="Any Price" min="0" step="0.01">
                </div>

                <div class="cp-filter-field">
                    <label for="cpSort">Sort By</label>
                    <select name="sort" id="cpSort">
                        @foreach($sortOptions as $value => $label)
                            <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="cp-filter-bottom">
                <label class="cp-stock-checkbox">
                    <input type="checkbox" name="in_stock" value="1" @checked($inStock)>
                    <span>Show available products only</span>
                </label>

                <button type="submit" class="cp-outline-btn"><i class="fas fa-filter"></i> Apply Filters</button>
            </div>
        </form>

        {{-- Active Filters --}}
        @if(count($activeFilters) > 0)
            <div class="cp-active-filters">
                <strong>Active Filters:</strong>

                @foreach($activeFilters as $key => $label)
                    @php
                        $remainingQuery = \Illuminate\Support\Arr::except($filterQuery, [$key]);
                        $filterUrl = url($shopUrl).($remainingQuery ? '?'.http_build_query($remainingQuery) : '');
                    @endphp

                    <a href="{{ $filterUrl }}" class="cp-filter-chip">{{ $label }} <i class="fas fa-xmark"></i></a>
                @endforeach

                <a href="{{ url($shopUrl) }}" class="cp-clear-filters">Clear All</a>
            </div>
        @endif

        {{-- Results Heading --}}
        <div class="cp-results-heading">
            <div>
                <span class="cp-eyebrow">EXPLORE OUR RANGE</span>
                <h2>{{ $selected_category ?: 'All Products' }}</h2>
                <p>{{ number_format($products->total()) }} products found</p>
            </div>

            @if($products->total() > 0)
                <span class="cp-results-count">Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ $products->total() }}</span>
            @endif
        </div>

        {{-- Horizontal Product Catalogue --}}
        <div class="cp-product-grid cp-catalogue-grid">
            @forelse($products as $product)
                <article class="cp-product-card cp-catalogue-card">

                    <a href="{{ url($productBaseUrl.$product->product_id) }}" class="cp-product-image">
                        @if($product->image && is_file(public_path($product->image)))
                            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" loading="lazy">
                        @else
                            <i class="fas fa-image"></i>
                        @endif
                    </a>

                    <div class="cp-product-content">
                        <span class="cp-product-label">
                            {{ $product->category && $product->category->status === 'active' ? $product->category->name : 'General Products' }}
                        </span>

                        <h3><a href="{{ url($productBaseUrl.$product->product_id) }}">{{ $product->name }}</a></h3>

                        <p>{{ \Illuminate\Support\Str::limit(strip_tags($product->description ?? ''), 100) }}</p>

                        <div class="cp-product-stock {{ $product->stock_quantity > 0 ? 'cp-stock-in' : 'cp-stock-out' }}">
                            <i class="fas fa-circle"></i>
                            {{ $product->stock_quantity > 0 ? 'In Stock' : 'Out of Stock' }}
                        </div>

                        <div class="cp-catalogue-price">
                            <small>SELLING PRICE</small>
                            <strong>RM {{ number_format($product->price, 2) }}</strong>
                        </div>

                        <div class="cp-catalogue-actions">
                            <a href="{{ url($productBaseUrl.$product->product_id) }}" class="cp-catalogue-detail">View Details <i class="fas fa-arrow-right"></i></a>

                            @if($product->stock_quantity > 0)
                                @if($isCustomer)
                                    <form method="post" action="{{ url('/customer/cart/add') }}" class="cp-cart-form">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->product_id }}">
                                        <input type="hidden" name="quantity" value="1">
                                        <input type="hidden" name="action" value="cart">

                                        <button type="submit" class="cp-catalogue-cart" title="Add to Cart"><i class="fas fa-cart-shopping"></i> Add to Cart</button>
                                    </form>
                                @else
                                    <a href="{{ url('/login') }}" class="cp-catalogue-cart" title="Login to add to cart"><i class="fas fa-cart-shopping"></i> Add to Cart</a>
                                @endif
                            @else
                                <button type="button" class="cp-catalogue-cart cp-cart-disabled" disabled><i class="fas fa-ban"></i> Unavailable</button>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="cp-catalogue-empty">
                    <i class="fas fa-box-open"></i>
                    <h2>No Products Found</h2>
                    <p>Try adjusting your search keywords or removing some filters.</p>
                    <a href="{{ url($shopUrl) }}" class="cp-primary-btn">Browse All Products</a>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if($products->hasPages())
            <div class="cp-shop-pagination">
                <span>Page {{ $products->currentPage() }} of {{ $products->lastPage() }}</span>

                <div class="cp-pagination-links">
                    @if($products->onFirstPage())
                        <span class="cp-page-link cp-page-disabled"><i class="fas fa-chevron-left"></i></span>
                    @else
                        <a href="{{ $products->previousPageUrl() }}" class="cp-page-link" aria-label="Previous page"><i class="fas fa-chevron-left"></i></a>
                    @endif

                    @for($i = max(1, $products->currentPage() - 2); $i <= min($products->lastPage(), $products->currentPage() + 2); $i++)
                        <a href="{{ $products->url($i) }}" class="cp-page-link {{ $products->currentPage() === $i ? 'active' : '' }}" @if($products->currentPage() === $i) aria-current="page" @endif>{{ $i }}</a>
                    @endfor

                    @if($products->hasMorePages())
                        <a href="{{ $products->nextPageUrl() }}" class="cp-page-link" aria-label="Next page"><i class="fas fa-chevron-right"></i></a>
                    @else
                        <span class="cp-page-link cp-page-disabled"><i class="fas fa-chevron-right"></i></span>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- Corporate Contact CTA --}}
    <section class="cp-contact-cta">
        <div class="cp-container cp-contact-cta-inner">
            <div>
                <span class="cp-eyebrow">NEED PROFESSIONAL ADVICE?</span>
                <h2>Find the right solution for your needs.</h2>
                <p>Get in touch with our team for product enquiries and technical assistance.</p>
            </div>

            <a href="{{ url($isCustomer ? '/customer/contactUs' : '/contactUs') }}" class="cp-light-btn">Contact Our Team <i class="fas fa-arrow-right"></i></a>
        </div>
    </section>
</main>

<script>
    (function() {
        const filterForm = document.getElementById('cpShopFilter');
        const minPrice = document.getElementById('cpMinPrice');
        const maxPrice = document.getElementById('cpMaxPrice');
        const sort = document.getElementById('cpSort');

        function validatePriceRange() {
            maxPrice.setCustomValidity('');

            if(minPrice.value !== '' && maxPrice.value !== '' && Number(maxPrice.value) < Number(minPrice.value)) {
                maxPrice.setCustomValidity('Maximum price must be greater than or equal to minimum price.');
                return false;
            }

            return true;
        }

        minPrice.addEventListener('input', validatePriceRange);
        maxPrice.addEventListener('input', validatePriceRange);

        filterForm.addEventListener('submit', function(event) {
            if(!validatePriceRange()) {
                event.preventDefault();
                maxPrice.reportValidity();
            }
        });

        sort.addEventListener('change', function() {
            validatePriceRange();
            filterForm.requestSubmit();
        });
    })();
</script>