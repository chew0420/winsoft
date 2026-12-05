@if($activeTheme === 'corporate')
    @include('themes.corporate.shopPageContent', ['userType' => 'customer'])
@elseif($activeTheme === 'minimalist')
    @include('themes.minimalist.shopPageContent', ['userType' => 'customer'])
@else

<main class="vs-page">
    <div class="vs-container">
        <div class="vs-breadcrumb">
            <a href="{{ url('/customerHomePage') }}">Home</a>
            <i class="fas fa-chevron-right"></i>
            <span>Shopping</span>
            @if($selected_category)
                <i class="fas fa-chevron-right"></i>
                <span>{{ $selected_category }}</span>
            @endif
        </div>

        <section class="vs-banner">
            <div>
                <span class="vs-eyebrow">EXPLORE OUR CATALOGUE</span>
                <h1>Shop IT Products</h1>
                <p>Find the right technology for work, gaming and everyday life.</p>
            </div>
            <i class="fas fa-laptop-code vs-banner-icon"></i>
        </section>

        @if(session()->has('success'))
            <div class="vs-alert vs-alert-success" role="status">
                <i class="fas fa-circle-check"></i>
                <div class="vs-alert-message">
                    <strong>Success</strong>
                    <span>{{ session()->get('success') }}</span>
                </div>
                <a href="{{ url('/customer/cart') }}" class="vs-alert-link">View Cart <i class="fas fa-arrow-right"></i></a>
                <button type="button" class="vs-alert-close" aria-label="Close notification" onclick="this.closest('.vs-alert').remove()"><i class="fas fa-xmark"></i></button>
            </div>
        @endif

        @if(session()->has('error'))
            <div class="vs-alert vs-alert-error" role="alert">
                <i class="fas fa-circle-exclamation"></i>
                <div class="vs-alert-message">
                    <strong>Unable to complete action</strong>
                    <span>{{ session()->get('error') }}</span>
                </div>
                <button type="button" class="vs-alert-close" aria-label="Close notification" onclick="this.closest('.vs-alert').remove()"><i class="fas fa-xmark"></i></button>
            </div>
        @endif

        @if($errors->any())
            <div class="vs-alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="get" action="{{ url('/customer/shop') }}" id="customerShopFilter">
            <div class="vs-layout">
                {{-- Filter Sidebar --}}
                <aside class="vs-sidebar" id="customerShopSidebar">
                    <div class="vs-sidebar-header">
                        <h2><i class="fas fa-sliders"></i> Filters</h2>
                        <a href="{{ url('/customer/shop') }}">Reset All</a>
                    </div>

                    {{-- Category Filter --}}
                    <div class="vs-filter-section">
                        <h3>Categories</h3>

                        <label class="vs-category-option">
                            <input type="radio" name="category" value="" @checked(!$selected_category)>
                            <span>All Products</span>
                        </label>

                        @foreach($categories as $category)
                            <label class="vs-category-option">
                                <input type="radio" name="category" value="{{ $category->name }}" @checked($selected_category === $category->name)>
                                <span>{{ $category->name }}</span>
                            </label>
                        @endforeach
                    </div>

                    {{-- Price Range --}}
                    <div class="vs-filter-section">
                        <h3>Price Range (RM)</h3>

                        <div class="vs-price-range">
                            <div>
                                <label for="minPrice">Minimum</label>
                                <input type="number" name="min_price" id="minPrice" value="{{ $minPrice }}" min="0" step="0.01" placeholder="0">
                            </div>

                            <div>
                                <label for="maxPrice">Maximum</label>
                                <input type="number" name="max_price" id="maxPrice" value="{{ $maxPrice }}" min="0" step="0.01" placeholder="Any">
                            </div>
                        </div>
                    </div>

                    {{-- Stock Availability --}}
                    <div class="vs-filter-section">
                        <h3>Availability</h3>

                        <label class="vs-category-option">
                            <input type="checkbox" name="in_stock" value="1" @checked($inStock)>
                            <span>In Stock Only</span>
                        </label>
                    </div>

                    <div class="vs-sidebar-footer">
                        <button type="submit" class="vs-primary-btn"><i class="fas fa-filter"></i> Apply Filters</button>
                    </div>
                </aside>

                {{-- Products --}}
                <section class="vs-main">
                    <div class="vs-toolbar">
                        <div class="vs-search-row">
                            <div class="vs-search-box">
                                <i class="fas fa-search"></i>
                                <input type="search" name="search" value="{{ $search }}" maxlength="200" placeholder="Search products..." aria-label="Search products">
                                <button type="submit">Search</button>
                            </div>
                        </div>

                        <div class="vs-toolbar-bottom">
                            <div class="vs-result-info">
                                <h2>{{ $selected_category ?: 'All Products' }}</h2>
                                <span>{{ $products->total() }} product(s) found</span>
                            </div>

                            <div class="vs-sort-actions">
                                <button type="button" class="vs-mobile-filter-btn" id="customerFilterToggle" aria-controls="customerShopSidebar" aria-expanded="false">
                                    <i class="fas fa-sliders"></i> Filters
                                </button>

                                <div class="vs-sort-box">
                                    <label for="productSort">Sort by:</label>
                                    <select name="sort" id="productSort">
                                        <option value="latest" @selected($sort === 'latest')>Latest Products</option>
                                        <option value="price_asc" @selected($sort === 'price_asc')>Price: Low to High</option>
                                        <option value="price_desc" @selected($sort === 'price_desc')>Price: High to Low</option>
                                        <option value="name_asc" @selected($sort === 'name_asc')>Name: A - Z</option>
                                        <option value="name_desc" @selected($sort === 'name_desc')>Name: Z - A</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Active Filters --}}
                    @if($search !== '' || $selected_category || $minPrice !== null || $maxPrice !== null || $inStock)
                        @php
                            $activeFilters = [
                                'search' => $search !== '' ? 'Search: '.$search : null,
                                'category' => $selected_category,
                                'min_price' => $minPrice !== null ? 'Min: RM '.number_format($minPrice, 2) : null,
                                'max_price' => $maxPrice !== null ? 'Max: RM '.number_format($maxPrice, 2) : null,
                                'in_stock' => $inStock ? 'In Stock Only' : null
                            ];
                        @endphp

                        <div class="vs-active-filters">
                            @foreach($activeFilters as $key => $label)
                                @if($label !== null)
                                    <a href="{{ url('/customer/shop').'?'.http_build_query(request()->except([$key, 'page'])) }}" class="vs-filter-chip">
                                        {{ $label }} <i class="fas fa-xmark"></i>
                                    </a>
                                @endif
                            @endforeach
                            <a href="{{ url('/customer/shop') }}" class="vs-clear-filters">Clear All</a>
                        </div>
                    @endif

                    {{-- Product Listing --}}
                    @if($products->count() > 0)
                        <div class="vs-product-grid">
                            @foreach($products as $product)
                                <article class="vs-product-card">
                                    <a href="{{ url('/customer/product/'.$product->product_id) }}" class="vs-product-image">
                                        @if($product->image && is_file(public_path($product->image)))
                                            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" loading="lazy">
                                        @else
                                            <div class="vs-no-image">
                                                <i class="fas fa-image"></i>
                                                <span>No Image Available</span>
                                            </div>
                                        @endif

                                        <span class="vs-stock-badge {{ $product->stock_quantity > 0 ? 'vs-stock-available' : 'vs-stock-unavailable' }}">
                                            {{ $product->stock_quantity > 0 ? 'In Stock' : 'Out of Stock' }}
                                        </span>
                                    </a>

                                    <div class="vs-product-body">
                                        <span class="vs-product-category">
                                            {{ $product->category && $product->category->status === 'active' ? $product->category->name : 'General Products' }}
                                        </span>

                                        <a href="{{ url('/customer/product/'.$product->product_id) }}" class="vs-product-name">
                                            {{ $product->name }}
                                        </a>

                                        <p>{{ \Illuminate\Support\Str::limit(strip_tags($product->description ?? ''), 80) }}</p>

                                        <div class="vs-product-price">RM {{ number_format($product->price, 2) }}</div>

                                        <div class="vs-product-actions">
                                            <a href="{{ url('/customer/product/'.$product->product_id) }}" class="vs-detail-btn">
                                                View Details <i class="fas fa-arrow-right"></i>
                                            </a>

                                            @if($product->stock_quantity > 0)
                                                <button type="submit" form="addCartForm{{ $product->product_id }}" class="vs-cart-btn" title="Add to Cart" aria-label="Add {{ $product->name }} to cart">
                                                    <i class="fas fa-cart-shopping"></i>
                                                </button>
                                            @else
                                                <button type="button" class="vs-cart-btn vs-cart-disabled" title="Out of stock" aria-label="Out of stock" disabled>
                                                    <i class="fas fa-cart-shopping"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        {{-- Pagination --}}
                        <div class="vs-pagination">
                            <span>Showing {{ $products->firstItem() }} - {{ $products->lastItem() }} of {{ $products->total() }} products</span>

                            @if($products->hasPages())
                                <div class="vs-pagination-links">
                                    @if($products->onFirstPage())
                                        <span class="vs-page-link vs-page-disabled"><i class="fas fa-chevron-left"></i></span>
                                    @else
                                        <a href="{{ $products->previousPageUrl() }}" class="vs-page-link" aria-label="Previous page"><i class="fas fa-chevron-left"></i></a>
                                    @endif

                                    @php
                                        $startPage = max(1, $products->currentPage() - 2);
                                        $endPage = min($products->lastPage(), $products->currentPage() + 2);
                                    @endphp

                                    @for($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++)
                                        <a href="{{ $products->url($pageNumber) }}" class="vs-page-link {{ $products->currentPage() === $pageNumber ? 'active' : '' }}" @if($products->currentPage() === $pageNumber) aria-current="page" @endif>
                                            {{ $pageNumber }}
                                        </a>
                                    @endfor

                                    @if($products->hasMorePages())
                                        <a href="{{ $products->nextPageUrl() }}" class="vs-page-link" aria-label="Next page"><i class="fas fa-chevron-right"></i></a>
                                    @else
                                        <span class="vs-page-link vs-page-disabled"><i class="fas fa-chevron-right"></i></span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="vs-empty">
                            <div class="vs-empty-icon"><i class="fas fa-box-open"></i></div>
                            <h3>No products found</h3>
                            <p>Try adjusting your search or filters to find what you are looking for.</p>
                            <a href="{{ url('/customer/shop') }}" class="vs-primary-btn">Browse All Products</a>
                        </div>
                    @endif
                </section>
            </div>
        </form>

        @foreach($products as $product)
            @if($product->stock_quantity > 0)
                <form method="post" action="{{ url('/customer/cart/add') }}" id="addCartForm{{ $product->product_id }}" hidden>
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->product_id }}">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="action" value="cart">
                </form>
            @endif
        @endforeach

    </div>
</main>

<script>
    (function() {
        const form = document.getElementById('customerShopFilter');
        const sort = document.getElementById('productSort');
        const minPrice = document.getElementById('minPrice');
        const maxPrice = document.getElementById('maxPrice');
        const sidebar = document.getElementById('customerShopSidebar');
        const filterToggle = document.getElementById('customerFilterToggle');

        function validatePriceRange() {
            const invalidRange = minPrice.value !== '' && maxPrice.value !== '' && Number(minPrice.value) > Number(maxPrice.value);

            maxPrice.setCustomValidity(invalidRange ? 'Maximum price must be greater than or equal to minimum price.' : '');
        }

        minPrice.addEventListener('input', validatePriceRange);
        maxPrice.addEventListener('input', validatePriceRange);

        form.addEventListener('submit', function(event) {
            validatePriceRange();

            if(!form.checkValidity()) {
                event.preventDefault();
                sidebar.classList.add('vs-sidebar-open');
                filterToggle.setAttribute('aria-expanded', 'true');
                form.reportValidity();
            }
        });

        sort.addEventListener('change', function() {
            validatePriceRange();

            if(!form.checkValidity()) {
                sidebar.classList.add('vs-sidebar-open');
                filterToggle.setAttribute('aria-expanded', 'true');
            }

            form.requestSubmit();
        });

        filterToggle.addEventListener('click', function() {
            const isOpen = sidebar.classList.toggle('vs-sidebar-open');
            this.setAttribute('aria-expanded', String(isOpen));
        });

        window.addEventListener('resize', function() {
            if(window.innerWidth > 768) {
                sidebar.classList.remove('vs-sidebar-open');
                filterToggle.setAttribute('aria-expanded', 'false');
            }
        });

        validatePriceRange();
    })();
</script>
@endif