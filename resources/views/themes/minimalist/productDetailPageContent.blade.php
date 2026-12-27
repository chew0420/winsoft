@php
    $isCustomer = $userType === 'customer';
    $homeUrl = $isCustomer ? '/customerHomePage' : '/';
    $shopUrl = $isCustomer ? '/customer/shop' : '/shop';
    $contactUrl = $isCustomer ? '/customer/contactUs' : '/contactUs';

    $hasImage = $product->image && is_file(public_path($product->image));
    $hasStock = $product->stock_quantity > 0;
    $activeCategory = $product->category && $product->category->status === 'active';
    $categoryName = $activeCategory ? $product->category->name : 'The Essentials';
@endphp

<main class="ml-pd-page">
    <div class="ml-container ml-pd-container">

        {{-- Breadcrumb --}}
        <div class="ml-breadcrumb">
            <a href="{{ url($homeUrl) }}">Discover</a>
            <span>/</span>
            <a href="{{ url($shopUrl) }}">Collection</a>

            @if($activeCategory)
                <span>/</span>
                <a href="{{ url($shopUrl).'?'.http_build_query(['category' => $categoryName]) }}">{{ $categoryName }}</a>
            @endif

            <span>/</span>
            <span>Product Details</span>
        </div>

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

        <div class="ml-pd-layout">

            {{-- Large Product Gallery --}}
            <div class="ml-pd-gallery">
                @if($hasImage)
                    <button type="button" class="ml-pd-image" id="mlPdImageTrigger" aria-label="Enlarge product image">
                        <img src="{{ asset($product->image) }}" alt="{{ $product->name }}">
                        <span class="ml-pd-expand"><i class="fas fa-expand"></i></span>

                        @if(!$hasStock)
                            <span class="ml-product-badge ml-sold-out">Sold Out</span>
                        @endif
                    </button>

                    <div class="ml-pd-gallery-caption">
                        <span>01 / 01</span>
                        <span><i class="fas fa-magnifying-glass-plus"></i> Click image to enlarge</span>
                    </div>
                @else
                    <div class="ml-pd-placeholder">
                        <i class="far fa-image"></i>
                        <span>No product image available</span>
                    </div>
                @endif
            </div>

            {{-- Product Information --}}
            <div class="ml-pd-information">
                <span class="ml-eyebrow">{{ strtoupper($categoryName) }}</span>
                <h1>{{ $product->name }}</h1>

                <div class="ml-pd-price">RM {{ number_format($product->price, 2) }}</div>
                <span class="ml-pd-price-note">Excluding delivery charges</span>

                <div class="ml-pd-stock {{ $hasStock ? 'ml-stock-available' : 'ml-stock-unavailable' }}">
                    <i class="far {{ $hasStock ? 'fa-check-circle' : 'fa-times-circle' }}"></i>
                    {{ $hasStock ? 'Available in stock' : 'Currently sold out' }}
                </div>

                @if(!empty(trim($product->description ?? '')))
                    <p class="ml-pd-short-description">{{ \Illuminate\Support\Str::limit(strip_tags($product->description), 200) }}</p>
                @endif

                {{-- Purchase Form --}}
                @if($hasStock)
                    <form method="{{ $isCustomer ? 'post' : 'get' }}" action="{{ url($isCustomer ? '/customer/cart/add' : '/login') }}" class="ml-pd-purchase-form">
                        @if($isCustomer)
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->product_id }}">
                        @endif

                        <div class="ml-pd-quantity-section">
                            <label for="mlPdQuantity">Quantity</label>

                            <div class="ml-pd-quantity-row">
                                <div class="ml-pd-quantity-control">
                                    <button type="button" id="mlPdMinus" aria-label="Decrease quantity"><i class="fas fa-minus"></i></button>
                                    <input type="number" @if($isCustomer) name="quantity" @endif id="mlPdQuantity" min="1" max="{{ $product->stock_quantity }}" value="1" step="1" readonly>
                                    <button type="button" id="mlPdPlus" aria-label="Increase quantity"><i class="fas fa-plus"></i></button>
                                </div>
                                <span>{{ $product->stock_quantity }} units available</span>
                            </div>
                        </div>

                        <div class="ml-pd-subtotal">
                            <span>Estimated Subtotal</span>
                            <strong id="mlPdSubtotal">RM {{ number_format($product->price, 2) }}</strong>
                        </div>

                        <div class="ml-pd-actions">
                            @if($isCustomer)
                                <button type="submit" name="action" value="cart" class="ml-primary-btn"><i class="fas fa-bag-shopping"></i> Add to Bag</button>
                                <button type="submit" name="action" value="buy" formaction="{{ url('/customer/checkout') }}" class="ml-outline-btn">Buy Now <i class="fas fa-arrow-right"></i></button>
                            @else
                                <a href="{{ url('/login') }}" class="ml-primary-btn"><i class="fas fa-bag-shopping"></i> Login to Add to Bag</a>
                                <a href="{{ url('/login') }}" class="ml-outline-btn">Login to Purchase <i class="fas fa-arrow-right"></i></a>
                            @endif
                        </div>
                    </form>

                    @if(!$isCustomer)
                        <p class="ml-pd-login-note">New here? <a href="{{ url('/register') }}">Create an account</a> to start shopping.</p>
                    @endif
                @else
                    <button type="button" class="ml-primary-btn ml-pd-sold-out-btn" disabled>Sold Out</button>
                @endif

                {{-- Product Information Accordion --}}
                <div class="ml-pd-accordions">
                    <details class="ml-pd-accordion">
                        <summary>
                            <span>Product Information</span>
                            <i class="fas fa-plus"></i>
                        </summary>

                        <dl class="ml-pd-specification">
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
                                <dd>{{ $categoryName }}</dd>
                            </div>
                            <div>
                                <dt>Availability</dt>
                                <dd>{{ $hasStock ? 'In Stock' : 'Out of Stock' }}</dd>
                            </div>
                        </dl>
                    </details>

                    <details class="ml-pd-accordion">
                        <summary>
                            <span>Delivery & Payment</span>
                            <i class="fas fa-plus"></i>
                        </summary>
                        <div class="ml-pd-accordion-content">
                            <p>Delivery charges and your final order total will be displayed during checkout.</p>
                            <p>Available payment options will be presented before placing your order.</p>
                        </div>
                    </details>

                    <details class="ml-pd-accordion">
                        <summary>
                            <span>Need Assistance?</span>
                            <i class="fas fa-plus"></i>
                        </summary>
                        <div class="ml-pd-accordion-content">
                            <p>Our team is here to help with product information and technical enquiries.</p>
                            <a href="{{ url($contactUrl) }}" class="ml-text-link">Contact Our Team <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </details>
                </div>
            </div>
        </div>
    </div>

    {{-- Product Story --}}
    <section class="ml-pd-story">
        <div class="ml-container">
            <span class="ml-eyebrow">A CLOSER LOOK</span>
            <h2>The Product Story</h2>
            <div class="ml-pd-story-divider"></div>

            @if(!empty(trim($product->description ?? '')))
                <div class="ml-pd-description">{{ $product->description }}</div>
            @else
                <p>No additional product information is available.</p>
            @endif
        </div>
    </section>

    {{-- Related Collection --}}
    @if($relatedProducts->isNotEmpty())
        @include('themes.minimalist.sections.products', [
            'sectionId' => null,
            'sectionTitle' => 'You May Also Like',
            'sectionProducts' => $relatedProducts,
            'isFeatured' => false,
            'userType' => $userType
        ])
    @endif

    {{-- Image Preview --}}
    @if($hasImage)
        <dialog id="mlPdImageModal" class="ml-pd-image-modal" aria-label="Product image preview">
            <div class="ml-pd-modal-header">
                <span>{{ $product->name }}</span>
                <button type="button" id="mlPdCloseModal" aria-label="Close image preview"><i class="fas fa-xmark"></i></button>
            </div>
            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}">
        </dialog>
    @endif
</main>

<script>
    (function() {
        const quantity = document.getElementById('mlPdQuantity');
        const minus = document.getElementById('mlPdMinus');
        const plus = document.getElementById('mlPdPlus');
        const subtotal = document.getElementById('mlPdSubtotal');
        const maxStock = @json((int)$product->stock_quantity);
        const unitPrice = @json((float)$product->price);

        function updateQuantity(value) {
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

        const imageTrigger = document.getElementById('mlPdImageTrigger');
        const imageModal = document.getElementById('mlPdImageModal');
        const closeModal = document.getElementById('mlPdCloseModal');

        if(imageTrigger && imageModal && closeModal) {
            imageTrigger.addEventListener('click', () => imageModal.showModal());
            closeModal.addEventListener('click', () => imageModal.close());

            imageModal.addEventListener('click', event => {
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