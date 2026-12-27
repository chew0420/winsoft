@php
    $isCustomer = $userType === 'customer';
    $homeUrl = $isCustomer ? '/customerHomePage' : '/';
    $shopUrl = $isCustomer ? '/customer/shop' : '/shop';
    $productBaseUrl = $isCustomer ? '/customer/product/' : '/product/';
    $contactUrl = $isCustomer ? '/customer/contactUs' : '/contactUs';

    $hasImage = $product->image && is_file(public_path($product->image));
    $hasStock = $product->stock_quantity > 0;
    $activeCategory = $product->category && $product->category->status === 'active';
    $categoryName = $activeCategory ? $product->category->name : 'General Products';
@endphp

<main class="cp-pd-page">

    {{-- Product Title Banner --}}
    <section class="cp-pd-hero">
        <div class="cp-container">
            <div class="cp-shop-breadcrumb">
                <a href="{{ url($homeUrl) }}">Home</a>
                <i class="fas fa-chevron-right"></i>
                <a href="{{ url($shopUrl) }}">Products</a>

                @if($activeCategory)
                    <i class="fas fa-chevron-right"></i>
                    <a href="{{ url($shopUrl).'?'.http_build_query(['category' => $categoryName]) }}">{{ $categoryName }}</a>
                @endif

                <i class="fas fa-chevron-right"></i>
                <span>Product Details</span>
            </div>

            <span class="cp-eyebrow">PRODUCT OVERVIEW / {{ strtoupper($categoryName) }}</span>
            <h1>{{ $product->name }}</h1>

            <div class="cp-pd-hero-meta">
                <span><i class="fas fa-barcode"></i> Product ID: #{{ $product->product_id }}</span>
                <span><i class="fas fa-layer-group"></i> {{ $categoryName }}</span>
            </div>
        </div>
    </section>

    <div class="cp-container cp-pd-content">

        {{-- Success Notification --}}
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

        {{-- Error Notification --}}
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

        <div class="cp-pd-layout">

            {{-- Left Column --}}
            <div class="cp-pd-left">

                {{-- Product Gallery --}}
                <section class="cp-pd-panel cp-pd-gallery">
                    <div class="cp-pd-panel-heading">
                        <h2><i class="fas fa-images"></i> Product Gallery</h2>

                        @if($hasImage)
                            <span>High Resolution Image</span>
                        @endif
                    </div>

                    @if($hasImage)
                        <button type="button" class="cp-pd-image-trigger" id="cpPdImageTrigger" aria-label="Enlarge product image">
                            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}">
                            <span class="cp-pd-expand-icon"><i class="fas fa-expand"></i></span>
                        </button>

                        <div class="cp-pd-image-caption"><i class="fas fa-magnifying-glass-plus"></i> Click image to enlarge</div>
                    @else
                        <div class="cp-pd-image-placeholder">
                            <i class="fas fa-image"></i>
                            <span>No Product Image Available</span>
                        </div>
                    @endif
                </section>

                {{-- Product Information --}}
                <section class="cp-pd-panel">
                    <div class="cp-pd-panel-heading">
                        <h2><i class="fas fa-circle-info"></i> Product Information</h2>
                    </div>

                    <dl class="cp-pd-information">
                        <div>
                            <dt>Product ID</dt>
                            <dd>#{{ $product->product_id }}</dd>
                        </div>

                        <div>
                            <dt>Product Name</dt>
                            <dd>{{ $product->name }}</dd>
                        </div>

                        <div>
                            <dt>Category</dt>
                            <dd>
                                @if($activeCategory)
                                    <a href="{{ url($shopUrl).'?'.http_build_query(['category' => $categoryName]) }}">{{ $categoryName }}</a>
                                @else
                                    {{ $categoryName }}
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt>Availability</dt>
                            <dd class="{{ $hasStock ? 'cp-stock-in' : 'cp-stock-out' }}">
                                <i class="fas fa-circle"></i> {{ $hasStock ? 'In Stock' : 'Out of Stock' }}
                            </dd>
                        </div>

                        <div>
                            <dt>Available Quantity</dt>
                            <dd>{{ max(0, $product->stock_quantity) }} units</dd>
                        </div>
                    </dl>
                </section>
            </div>

            {{-- Right Column --}}
            <div class="cp-pd-right">

                {{-- Purchase Panel --}}
                <section class="cp-pd-panel cp-pd-purchase">
                    <span class="cp-eyebrow">PURCHASE INFORMATION</span>
                    <h2>Order This Product</h2>

                    <div class="cp-pd-price">
                        <span>UNIT PRICE</span>
                        <strong>RM {{ number_format($product->price, 2) }}</strong>
                        <small>Excluding delivery charges</small>
                    </div>

                    <div class="cp-pd-stock-status {{ $hasStock ? 'cp-pd-stock-available' : 'cp-pd-stock-unavailable' }}">
                        <i class="fas {{ $hasStock ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>

                        <div>
                            <strong>{{ $hasStock ? 'Available for Purchase' : 'Currently Unavailable' }}</strong>
                            <span>{{ $hasStock ? $product->stock_quantity.' units currently in stock' : 'Please check back again later.' }}</span>
                        </div>
                    </div>

                    @if($hasStock)
                        <form method="{{ $isCustomer ? 'post' : 'get' }}" action="{{ url($isCustomer ? '/customer/cart/add' : '/login') }}" id="cpPdPurchaseForm" class="cp-pd-purchase-form">
                            @if($isCustomer)
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->product_id }}">
                            @endif

                            <div class="cp-pd-quantity-section">
                                <label for="cpPdQuantity">Order Quantity</label>

                                <div class="cp-pd-quantity-row">
                                    <div class="cp-pd-quantity-selector">
                                        <button type="button" id="cpPdMinus" aria-label="Decrease quantity"><i class="fas fa-minus"></i></button>

                                        <input type="number" @if($isCustomer) name="quantity" @endif id="cpPdQuantity" value="1" min="1" max="{{ $product->stock_quantity }}" step="1" readonly>

                                        <button type="button" id="cpPdPlus" aria-label="Increase quantity"><i class="fas fa-plus"></i></button>
                                    </div>

                                    <span>Max {{ $product->stock_quantity }} units</span>
                                </div>
                            </div>

                            <div class="cp-pd-subtotal">
                                <span>Estimated Subtotal</span>
                                <strong id="cpPdSubtotal">RM {{ number_format($product->price, 2) }}</strong>
                                <small>Delivery charges will be calculated during checkout.</small>
                            </div>

                            <div class="cp-pd-actions">
                                @if($isCustomer)
                                    <button type="submit" name="action" value="cart" class="cp-pd-cart-btn"><i class="fas fa-cart-shopping"></i> Add to Cart</button>
                                    <button type="submit" name="action" value="buy" formaction="{{ url('/customer/checkout') }}" class="cp-pd-buy-btn"><i class="fas fa-bolt"></i> Buy Now</button>
                                @else
                                    <a href="{{ url('/login') }}" class="cp-pd-cart-btn"><i class="fas fa-cart-shopping"></i> Login to Add to Cart</a>
                                    <a href="{{ url('/login') }}" class="cp-pd-buy-btn"><i class="fas fa-bolt"></i> Login to Purchase</a>
                                @endif
                            </div>
                        </form>

                        @if(!$isCustomer)
                            <div class="cp-pd-login-notice">
                                <i class="fas fa-user-plus"></i>
                                <p>New customer? <a href="{{ url('/register') }}">Create an account</a> to purchase products and access our services.</p>
                            </div>
                        @endif
                    @else
                        <button type="button" class="cp-pd-buy-btn cp-pd-disabled" disabled><i class="fas fa-ban"></i> Out of Stock</button>
                    @endif

                    <div class="cp-pd-purchase-note">
                        <i class="fas fa-circle-info"></i>
                        <p>Product availability and your final order total are subject to confirmation during checkout.</p>
                    </div>
                </section>

                {{-- Professional Enquiries --}}
                <section class="cp-pd-support">
                    <div class="cp-pd-support-icon"><i class="fas fa-headset"></i></div>

                    <div>
                        <h3>Need Professional Advice?</h3>
                        <p>Contact our team for product enquiries, compatibility information and technical assistance.</p>
                        <a href="{{ url($contactUrl) }}" class="cp-text-link">Contact Our Team <i class="fas fa-arrow-right"></i></a>
                    </div>
                </section>

            </div>
        </div>

        {{-- Product Description --}}
        <section class="cp-pd-overview cp-pd-panel">
            <span class="cp-eyebrow">DETAILED INFORMATION</span>
            <h2>Product Overview</h2>

            @if(!empty(trim($product->description ?? '')))
                <div class="cp-pd-description">{{ $product->description }}</div>
            @else
                <p class="cp-pd-description-empty">No additional product information is available.</p>
            @endif
        </section>

        {{-- Related Products --}}
        @if($relatedProducts->isNotEmpty())
            @include('themes.corporate.sections.products', [
                'sectionId' => null,
                'sectionTitle' => 'Related Products',
                'sectionProducts' => $relatedProducts,
                'isFeatured' => false,
                'userType' => $userType
            ])
        @endif
    </div>

    {{-- Contact CTA --}}
    <section class="cp-contact-cta">
        <div class="cp-container cp-contact-cta-inner">
            <div>
                <span class="cp-eyebrow">HERE TO HELP</span>
                <h2>Find the right technology solution.</h2>
                <p>Our team is ready to assist with your product and service enquiries.</p>
            </div>

            <a href="{{ url($contactUrl) }}" class="cp-light-btn">Contact Our Team <i class="fas fa-arrow-right"></i></a>
        </div>
    </section>

    {{-- Product Image Modal --}}
    @if($hasImage)
        <dialog id="cpPdImageModal" class="cp-pd-image-modal">
            <div class="cp-pd-modal-header">
                <strong>{{ $product->name }}</strong>
                <button type="button" id="cpPdCloseModal" aria-label="Close image preview"><i class="fas fa-xmark"></i></button>
            </div>

            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}">
        </dialog>
    @endif
</main>

<script>
    (function() {
        const quantity = document.getElementById('cpPdQuantity');
        const minus = document.getElementById('cpPdMinus');
        const plus = document.getElementById('cpPdPlus');
        const subtotal = document.getElementById('cpPdSubtotal');
        const maxStock = @json((int)$product->stock_quantity);
        const unitPrice = @json((float)$product->price);

        function updateQuantity(value) {
            if(!quantity) {
                return;
            }

            const selectedQuantity = Math.max(1, Math.min(maxStock, parseInt(value, 10) || 1));

            quantity.value = selectedQuantity;
            minus.disabled = selectedQuantity <= 1;
            plus.disabled = selectedQuantity >= maxStock;

            subtotal.textContent = 'RM ' + (unitPrice * selectedQuantity).toLocaleString('en-MY', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        if(quantity && minus && plus && subtotal) {
            minus.addEventListener('click', () => updateQuantity(Number(quantity.value) - 1));
            plus.addEventListener('click', () => updateQuantity(Number(quantity.value) + 1));
            updateQuantity(1);
        }

        const imageTrigger = document.getElementById('cpPdImageTrigger');
        const imageModal = document.getElementById('cpPdImageModal');
        const closeModal = document.getElementById('cpPdCloseModal');

        if(imageTrigger && imageModal && closeModal) {
            imageTrigger.addEventListener('click', () => imageModal.showModal());
            closeModal.addEventListener('click', () => imageModal.close());

            imageModal.addEventListener('click', function(event) {
                if(event.target === imageModal) {
                    const rect = imageModal.getBoundingClientRect();

                    if(event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) {
                        imageModal.close();
                    }
                }
            });
        }
    })();
</script>