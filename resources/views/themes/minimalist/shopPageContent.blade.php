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

<main class="ml-shop">

    {{-- Collection Header --}}
    <section class="ml-shop-hero">
        <div class="ml-container">
            <div class="ml-breadcrumb">
                <a href="{{ url($homeUrl) }}">Discover</a>
                <span>/</span>
                <span>Collection</span>
            </div>
            <span class="ml-eyebrow">THOUGHTFULLY SELECTED</span>
            <h1>{{ $selected_category ?: 'The Collection' }}</h1>
            <p>Discover technology for work, life and everything in between.</p>
        </div>
    </section>

    <div class="ml-container ml-shop-content">

        {{-- Notifications --}}
        @if(session('success'))
            <div class="ml-notification ml-notification-success" role="status">
                <i class="far fa-check-circle"></i>
                <div>{{ session('success') }}</div>
                @if($isCustomer)
                    <a href="{{ url('/customer/cart') }}">View Bag <i class="fas fa-arrow-right"></i></a>
                @endif
                <button type="button" aria-label="Close notification" onclick="this.closest('.ml-notification').remove()"><i class="fas fa-xmark"></i></button>
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div class="ml-notification ml-notification-error" role="alert">
                <i class="fas fa-circle-exclamation"></i>
                <div>
                    @if(session('error'))
                        <p>{{ session('error') }}</p>
                    @endif
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
                <button type="button" aria-label="Close notification" onclick="this.closest('.ml-notification').remove()"><i class="fas fa-xmark"></i></button>
            </div>
        @endif

        {{-- Filter and Sorting --}}
        <form method="get" action="{{ url($shopUrl) }}" id="mlShopFilter" class="ml-shop-filter-form">
            <div class="ml-shop-toolbar">
                <button type="button" class="ml-filter-toggle" id="mlFilterToggle" aria-controls="mlFilterPanel" aria-expanded="false">
                    <i class="fas fa-sliders"></i>
                    <span>Filter @if(count($activeFilters)) ({{ count($activeFilters) }}) @endif</span>
                    <i class="fas fa-chevron-down ml-filter-chevron"></i>
                </button>

                <span class="ml-results-count">{{ number_format($products->total()) }} {{ $products->total() === 1 ? 'product' : 'products' }}</span>

                <div class="ml-sort-field">
                    <label for="mlSort">Sort by:</label>
                    <select name="sort" id="mlSort">
                        @foreach($sortOptions as $value => $label)
                            <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Collapsible Filter Panel --}}
            <div class="ml-filter-panel" id="mlFilterPanel" hidden>
                <div class="ml-filter-heading">
                    <div>
                        <span class="ml-eyebrow">REFINE YOUR COLLECTION</span>
                        <h2>Find your essentials.</h2>
                    </div>
                    <a href="{{ url($shopUrl) }}" class="ml-text-link">Reset Filters</a>
                </div>

                <div class="ml-filter-search">
                    <i class="fas fa-magnifying-glass"></i>
                    <input type="search" name="search" value="{{ $search }}" maxlength="200" placeholder="Search the collection..." aria-label="Search the collection">
                </div>

                <div class="ml-filter-grid">
                    <div class="ml-filter-field">
                        <label for="mlCategory">Category</label>
                        <select name="category" id="mlCategory">
                            <option value="">All Categories</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->name }}" @selected($selected_category === $category->name)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="ml-filter-field">
                        <label for="mlMinPrice">Minimum Price (RM)</label>
                        <input type="number" name="min_price" id="mlMinPrice" value="{{ $minPrice }}" min="0" step="0.01" placeholder="0.00">
                    </div>

                    <div class="ml-filter-field">
                        <label for="mlMaxPrice">Maximum Price (RM)</label>
                        <input type="number" name="max_price" id="mlMaxPrice" value="{{ $maxPrice }}" min="0" step="0.01" placeholder="Any Price">
                    </div>
                </div>

                <div class="ml-filter-bottom">
                    <label class="ml-stock-checkbox">
                        <input type="checkbox" name="in_stock" value="1" @checked($inStock)>
                        <span>Available products only</span>
                    </label>
                    <button type="submit" class="ml-primary-btn">Apply Filters <i class="fas fa-arrow-right"></i></button>
                </div>
            </div>
        </form>

        {{-- Active Filter Chips --}}
        @if(count($activeFilters) > 0)
            <div class="ml-active-filters">
                @foreach($activeFilters as $key => $label)
                    @php
                        $remainingQuery = \Illuminate\Support\Arr::except($filterQuery, [$key]);
                        $filterUrl = url($shopUrl).($remainingQuery ? '?'.http_build_query($remainingQuery) : '');
                    @endphp

                    <a href="{{ $filterUrl }}" class="ml-filter-chip">{{ $label }} <i class="fas fa-xmark"></i></a>
                @endforeach
                <a href="{{ url($shopUrl) }}" class="ml-text-link">Clear All</a>
            </div>
        @endif

        {{-- Product Collection --}}
        <div class="ml-product-grid ml-shop-grid">
            @forelse($products as $product)
                <article class="ml-product-card ml-shop-product">
                    <a href="{{ url($productBaseUrl.$product->product_id) }}" class="ml-product-image" aria-label="View {{ $product->name }}">
                        @if($product->image && is_file(public_path($product->image)))
                            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" loading="lazy">
                        @else
                            <i class="far fa-image ml-image-placeholder"></i>
                        @endif

                        @if($product->stock_quantity <= 0)
                            <span class="ml-product-badge ml-sold-out">Sold Out</span>
                        @endif

                        <span class="ml-product-discover">Explore Product <i class="fas fa-arrow-right"></i></span>
                    </a>

                    <div class="ml-product-content">
                        <span class="ml-shop-category">{{ $product->category && $product->category->status === 'active' ? $product->category->name : 'The Essentials' }}</span>
                        <h3><a href="{{ url($productBaseUrl.$product->product_id) }}">{{ $product->name }}</a></h3>
                        <span class="ml-product-price">RM {{ number_format($product->price, 2) }}</span>
                    </div>

                    <div class="ml-shop-product-actions">
                        <a href="{{ url($productBaseUrl.$product->product_id) }}" class="ml-detail-btn">View Details <i class="fas fa-arrow-right"></i></a>

                        @if($product->stock_quantity > 0)
                            @if($isCustomer)
                                <form method="post" action="{{ url('/customer/cart/add') }}" class="ml-cart-form">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->product_id }}">
                                    <input type="hidden" name="quantity" value="1">
                                    <input type="hidden" name="action" value="cart">
                                    <button type="submit" class="ml-add-to-bag" title="Add to Cart" aria-label="Add {{ $product->name }} to cart"><i class="fas fa-bag-shopping"></i></button>
                                </form>
                            @else
                                <a href="{{ url('/login') }}" class="ml-add-to-bag" title="Login to Add to Cart" aria-label="Login to add product to cart"><i class="fas fa-bag-shopping"></i></a>
                            @endif
                        @else
                            <button type="button" class="ml-add-to-bag ml-bag-disabled" disabled aria-label="Out of stock"><i class="fas fa-ban"></i></button>
                        @endif
                    </div>
                </article>
            @empty
                <div class="ml-empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>Nothing found this time.</h3>
                    <p>Try another search or discover our complete collection.</p>
                    <a href="{{ url($shopUrl) }}" class="ml-outline-btn">View All Products <i class="fas fa-arrow-right"></i></a>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if($products->hasPages())
            <div class="ml-shop-pagination">
                <p>Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ $products->total() }} products</p>

                <nav class="ml-pagination-links" aria-label="Product pagination">
                    @if($products->onFirstPage())
                        <span class="ml-page-link ml-page-disabled"><i class="fas fa-chevron-left"></i></span>
                    @else
                        <a href="{{ $products->previousPageUrl() }}" class="ml-page-link" aria-label="Previous page"><i class="fas fa-chevron-left"></i></a>
                    @endif

                    @for($i = max(1, $products->currentPage() - 2); $i <= min($products->lastPage(), $products->currentPage() + 2); $i++)
                        <a href="{{ $products->url($i) }}" class="ml-page-link {{ $products->currentPage() === $i ? 'active' : '' }}" @if($products->currentPage() === $i) aria-current="page" @endif>{{ $i }}</a>
                    @endfor

                    @if($products->hasMorePages())
                        <a href="{{ $products->nextPageUrl() }}" class="ml-page-link" aria-label="Next page"><i class="fas fa-chevron-right"></i></a>
                    @else
                        <span class="ml-page-link ml-page-disabled"><i class="fas fa-chevron-right"></i></span>
                    @endif
                </nav>
            </div>
        @endif
    </div>

    <section class="ml-service-cta">
        <div class="ml-container">
            <span class="ml-eyebrow">PERSONALISED SUPPORT</span>
            <h2>Find what feels right for you.</h2>
            <p>Need help choosing the right technology? We are here to assist.</p>
            <div class="ml-cta-actions">
                <a href="{{ url($isCustomer ? '/customer/contactUs' : '/contactUs') }}" class="ml-outline-btn">Get in Touch <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
    </section>
</main>

<script>
    (function() {
        const filterForm = document.getElementById('mlShopFilter');
        const filterToggle = document.getElementById('mlFilterToggle');
        const filterPanel = document.getElementById('mlFilterPanel');
        const minPrice = document.getElementById('mlMinPrice');
        const maxPrice = document.getElementById('mlMaxPrice');
        const sort = document.getElementById('mlSort');

        function setFilter(open) {
            filterPanel.hidden = !open;
            filterToggle.setAttribute('aria-expanded', String(open));
            filterToggle.classList.toggle('active', open);
        }

        function validatePriceRange() {
            maxPrice.setCustomValidity('');

            if(minPrice.value !== '' && maxPrice.value !== '' && Number(maxPrice.value) < Number(minPrice.value)) {
                maxPrice.setCustomValidity('Maximum price must be greater than or equal to minimum price.');
                return false;
            }

            return true;
        }

        filterToggle.addEventListener('click', () => setFilter(filterPanel.hidden));

        minPrice.addEventListener('input', validatePriceRange);
        maxPrice.addEventListener('input', validatePriceRange);

        filterForm.addEventListener('invalid', () => setFilter(true), true);

        filterForm.addEventListener('submit', event => {
            if(!validatePriceRange()) {
                event.preventDefault();
                setFilter(true);
                maxPrice.reportValidity();
            }
        });

        sort.addEventListener('change', () => {
            if(!validatePriceRange()) {
                setFilter(true);
                maxPrice.reportValidity();
                return;
            }

            filterForm.requestSubmit();
        });
    })();
</script>