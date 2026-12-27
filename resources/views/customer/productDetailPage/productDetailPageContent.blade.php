@if($activeTheme === 'corporate')
    @include('themes.corporate.productDetailPageContent', ['userType' => 'customer'])
@elseif($activeTheme === 'minimalist')
    @include('themes.minimalist.productDetailPageContent', ['userType' => 'customer'])
@else

@php
    $hasImage = $product->image && is_file(public_path($product->image));
    $hasStock = $product->stock_quantity > 0;
    $activeCategory = $product->category && $product->category->status === 'active';
@endphp

<main class="vpd-page">
    <div class="vs-container">
        {{-- Breadcrumb --}}
        <div class="vs-breadcrumb">
            <a href="{{ url('/customerHomePage') }}">Home</a>
            <i class="fas fa-chevron-right"></i>
            <a href="{{ url('/customer/shop') }}">Shopping</a>

            @if($activeCategory)
                <i class="fas fa-chevron-right"></i>
                <a href="{{ url('/customer/shop').'?'.http_build_query(['category' => $product->category->name]) }}">{{ $product->category->name }}</a>
            @endif

            <i class="fas fa-chevron-right"></i>
            <span>Product Details</span>
        </div>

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
            <div class="vs-alert vs-alert-error" role="alert">
                <i class="fas fa-circle-exclamation"></i>
                <div class="vs-alert-message">
                    <strong>Please check your request</strong>
                    @foreach($errors->all() as $error)
                        <span>{{ $error }}</span>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="vpd-product-layout">
            {{-- Product Image --}}
            <section class="vpd-gallery">
                <div class="vpd-main-image">
                    @if($hasImage)
                        <button type="button" class="vpd-image-trigger" id="vpdImageTrigger" aria-label="Enlarge product image">
                            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}">
                            <span class="vpd-zoom-btn"><i class="fas fa-expand"></i></span>
                        </button>
                    @else
                        <div class="vpd-no-image">
                            <i class="fas fa-image"></i>
                            <span>No Image Available</span>
                        </div>
                    @endif
                </div>

                @if($hasImage)
                    <div class="vpd-gallery-caption"><i class="fas fa-magnifying-glass-plus"></i> Click image to enlarge</div>
                @endif
            </section>

            {{-- Product Information --}}
            <section class="vpd-information">
                <span class="vpd-category">{{ $activeCategory ? $product->category->name : 'General Products' }}</span>

                <h1>{{ $product->name }}</h1>

                <div class="vpd-product-meta">
                    <span class="vpd-stock-status {{ $hasStock ? 'vpd-available' : 'vpd-unavailable' }}">
                        <i class="fas {{ $hasStock ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
                        {{ $hasStock ? 'In Stock' : 'Out of Stock' }}
                    </span>

                    <span class="vpd-product-id">Product #{{ $product->product_id }}</span>
                </div>

                <div class="vpd-price-section">
                    <span>Selling Price</span>
                    <div class="vpd-price">RM {{ number_format($product->price, 2) }}</div>
                </div>

                <!-- <div class="vpd-short-description">
                    {{ \Illuminate\Support\Str::limit(strip_tags($product->description ?? ''), 180) }}
                </div> -->

                @if($hasStock)
                    <form method="post" action="{{ url('/customer/cart/add') }}" id="vpdPurchaseForm" class="vpd-purchase-form">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->product_id }}">

                        {{-- Quantity Selector --}}
                        <div class="vpd-quantity-section">
                            <label for="vpdQuantity">Quantity</label>

                            <div class="vpd-quantity-row">
                                <div class="vpd-quantity-selector">
                                    <button type="button" id="vpdMinus" aria-label="Decrease quantity"><i class="fas fa-minus"></i></button>
                                    <input type="number" name="quantity" id="vpdQuantity" value="1" min="1" max="{{ $product->stock_quantity }}" step="1" aria-label="Quantity" readonly>
                                    <button type="button" id="vpdPlus" aria-label="Increase quantity"><i class="fas fa-plus"></i></button>
                                </div>

                                <span class="vpd-stock-text">{{ $product->stock_quantity }} units available</span>
                            </div>
                        </div>

                        {{-- Estimated Subtotal --}}
                        <div class="vpd-subtotal">
                            <div>
                                <span>Estimated Subtotal</span>
                                <small>Excluding delivery charges</small>
                            </div>
                            <strong id="vpdSubtotal">RM {{ number_format($product->price, 2) }}</strong>
                        </div>

                        {{-- Purchase Actions --}}
                        <div class="vpd-purchase-actions">
                            <button type="submit" name="action" value="cart" class="vpd-cart-btn"><i class="fas fa-cart-shopping"></i> Add to Cart</button>
                            <button
                                type="submit"
                                name="action"
                                value="buy"
                                formaction="{{ url('/customer/checkout') }}"
                                class="vpd-buy-btn"
                            >
                                <i class="fas fa-bolt"></i> Buy Now
                            </button>
                        </div>
                    </form>

                    <div class="vpd-purchase-notice">
                        <i class="fas fa-circle-info"></i>
                        <p>Product availability will be confirmed during checkout. Delivery charges will be calculated before placing your order.</p>
                    </div>
                @else
                    <div class="vpd-out-of-stock">
                        <i class="fas fa-box-open"></i>
                        <div>
                            <strong>Currently Out of Stock</strong>
                            <p>This product is currently unavailable for purchase.</p>
                        </div>
                    </div>

                    <button type="button" class="vpd-buy-btn vpd-disabled" disabled><i class="fas fa-cart-shopping"></i> Out of Stock</button>
                @endif

                <div class="vpd-help">
                    <i class="fas fa-headset"></i>
                    <div>
                        <strong>Need help with this product?</strong>
                        <p>Contact our team for more product information.</p>
                    </div>
                    <a href="{{ url('/customer/contactUs') }}">Contact Us <i class="fas fa-arrow-right"></i></a>
                </div>
            </section>
        </div>

        {{-- Product Description --}}
        <section class="vpd-description-card">
            <div class="vpd-section-header">
                <h2><i class="fas fa-align-left"></i> Product Description</h2>
            </div>

            <div class="vpd-description-content">
                {{ $product->description ?: 'No product description available.' }}
            </div>
        </section>

        {{-- Related Products --}}
        @if($relatedProducts->isNotEmpty())
            <section class="vpd-related-section">
                <div class="vpd-related-header">
                    <div>
                        <span>EXPLORE MORE</span>
                        <h2>You May Also Like</h2>
                        <p>Discover more products from our catalogue.</p>
                    </div>

                    <a href="{{ url('/customer/shop') }}" class="vs-outline-btn">View All Products <i class="fas fa-arrow-right"></i></a>
                </div>

                <div class="vpd-related-grid">
                    @foreach($relatedProducts as $related)
                        <article class="vs-product-card">
                            <a href="{{ url('/customer/product/'.$related->product_id) }}" class="vs-product-image">
                                @if($related->image && is_file(public_path($related->image)))
                                    <img src="{{ asset($related->image) }}" alt="{{ $related->name }}" loading="lazy">
                                @else
                                    <div class="vs-no-image">
                                        <i class="fas fa-image"></i>
                                        <span>No Image Available</span>
                                    </div>
                                @endif

                                <span class="vs-stock-badge {{ $related->stock_quantity > 0 ? 'vs-stock-available' : 'vs-stock-unavailable' }}">
                                    {{ $related->stock_quantity > 0 ? 'In Stock' : 'Out of Stock' }}
                                </span>
                            </a>

                            <div class="vs-product-body">
                                <span class="vs-product-category">{{ $related->category && $related->category->status === 'active' ? $related->category->name : 'General Products' }}</span>

                                <a href="{{ url('/customer/product/'.$related->product_id) }}" class="vs-product-name">{{ $related->name }}</a>

                                <div class="vs-product-price">RM {{ number_format($related->price, 2) }}</div>

                                <div class="vs-product-actions">
                                    <a href="{{ url('/customer/product/'.$related->product_id) }}" class="vs-detail-btn">View Details <i class="fas fa-arrow-right"></i></a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</main>

{{-- Image Preview Modal --}}
@if($hasImage)
    <dialog class="vpd-image-modal" id="vpdImageModal" aria-labelledby="vpdModalTitle">
        <div class="vpd-modal-header">
            <strong id="vpdModalTitle">{{ $product->name }}</strong>
            <button type="button" id="vpdCloseModal" aria-label="Close image preview"><i class="fas fa-xmark"></i></button>
        </div>

        <div class="vpd-modal-image">
            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}">
        </div>
    </dialog>
@endif

<script>
    (function() {
        const quantity = document.getElementById('vpdQuantity');
        const minus = document.getElementById('vpdMinus');
        const plus = document.getElementById('vpdPlus');
        const subtotal = document.getElementById('vpdSubtotal');

        const maxStock = @json((int)$product->stock_quantity);
        const unitPrice = @json((float)$product->price);

        if(quantity && minus && plus && subtotal) {
            function updateQuantity(value) {
                const newQuantity = Math.max(1, Math.min(maxStock, Math.floor(Number(value) || 1)));

                quantity.value = newQuantity;
                minus.disabled = newQuantity <= 1;
                plus.disabled = newQuantity >= maxStock;

                subtotal.textContent = 'RM ' + (unitPrice * newQuantity).toLocaleString('en-MY', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            minus.addEventListener('click', function() {
                updateQuantity(Number(quantity.value) - 1);
            });

            plus.addEventListener('click', function() {
                updateQuantity(Number(quantity.value) + 1);
            });

            updateQuantity(1);
        }

        const modal = document.getElementById('vpdImageModal');
        const imageTrigger = document.getElementById('vpdImageTrigger');
        const closeModal = document.getElementById('vpdCloseModal');

        if(modal && imageTrigger && closeModal) {
            imageTrigger.addEventListener('click', function() {
                modal.showModal();
            });

            closeModal.addEventListener('click', function() {
                modal.close();
            });

            modal.addEventListener('click', function(event) {
                if(event.target === modal) {
                    modal.close();
                }
            });
        }
    })();
</script>
@endif