<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Winsoft Solutions</title>
    <link href="{{ $versionedAsset('css/customer.css') }}" rel="stylesheet"/>
</head>
<body>
<div class="co-page {{ $activeTheme === 'corporate' ? 'cp-checkout-page' : ($activeTheme === 'minimalist' ? 'ml-checkout-page' : '') }}">

    <div class="co-container">
        {{-- =====================================================
             PAGE HEADER
        ===================================================== --}}
        <div class="co-page-header">
            <div>
                @if($activeTheme === 'minimalist')
                    <span class="co-eyebrow">THE FINAL STEP</span>
                    <h1>Complete your order.</h1>
                    <p>Review your delivery details and payment method before placing your order.</p>
                @else
                    <span class="co-eyebrow">
                        Secure Checkout
                    </span>
                    <h1>
                        Complete Your Order
                    </h1>
                    <p>
                        Review your delivery information,
                        products and payment method before placing your order.
                    </p>
                @endif
            </div>
            <a
                href="{{ url($returnUrl ?? '/customer/cart') }}"
                class="co-back-cart"
            >
                {{ ($isBuyNow ?? false)
                    ? '← Back to Product'
                    : '← Back to Cart' }}
            </a>

        </div>
        @if($activeTheme === 'corporate')
            @include('themes.corporate.sections.purchaseProgress', ['purchaseStep' => 2])
        @elseif($activeTheme === 'minimalist')
            @include('themes.minimalist.sections.purchaseProgress', ['purchaseStep' => 2])
        @endif

        {{-- =====================================================
             DELIVERY ADDRESS
        ===================================================== --}}
        <section class="co-address-card">
            <div class="co-section-heading">
                <div class="co-section-number">
                    1
                </div>

                <div>
                    <span class="co-section-label">
                        Delivery
                    </span>
                    <h2>
                        Delivery Address
                    </h2>
                </div>
            </div>

            <div class="co-address-content">
                <div class="co-address-person">
                    <strong>
                        {{ $customer->name }}
                    </strong>
                    <span>
                        {{ $customer->phone_number }}
                    </span>
                </div>

                <div class="co-address-text">

                    {{ $customer->address }}

                </div>

                <a
                    href="{{ url('/customer/profile') }}"
                    class="co-change-address"
                >
                    Change
                </a>
            </div>

            <input
                type="hidden"
                id="shipping_address"
                value="{{ $customer->address }}"
            >
        </section>

        {{-- =====================================================
             MAIN CHECKOUT LAYOUT
        ===================================================== --}}
        <div class="co-layout">

            {{-- =================================================
                 LEFT COLUMN
            ================================================== --}}
            <div class="co-left-column">

                {{-- =============================================
                     PRODUCTS ORDERED
                ============================================== --}}
                <section class="co-card">
                    <div class="co-section-heading">
                        <div class="co-section-number">
                            2
                        </div>

                        <div>
                            <span class="co-section-label">
                                Your Order
                            </span>
                            <h2>
                                Products Ordered
                            </h2>
                        </div>
                    </div>

                    <div class="co-product-list">
                        @if($activeTheme === 'corporate')
                            <div class="cp-order-table-heading">
                                <span>Product Information</span>
                                <span>Quantity</span>
                                <span>Amount</span>
                            </div>
                        @endif
                        
                        @foreach($cartItems as $item)
                            <div class="co-product-item">

                                {{-- PRODUCT IMAGE --}}
                                <a
                                    href="{{ url('/customer/product/'.$item->product->product_id) }}"
                                    class="co-product-image"
                                >
                                    @if($item->product->image)
                                        <img
                                            src="{{ asset($item->product->image) }}"
                                            alt="{{ $item->product->name }}"
                                        >
                                    @else
                                        <div class="co-product-placeholder">
                                            No Image
                                        </div>
                                    @endif
                                </a>

                                {{-- PRODUCT DETAILS --}}
                                <div class="co-product-info">
                                    <a
                                        href="{{ url('/customer/product/'.$item->product->product_id) }}"
                                        class="co-product-name"
                                    >
                                        {{ $item->product->name }}
                                    </a>

                                    <div class="co-product-unit">
                                        RM
                                        {{ number_format($item->product->price, 2) }}
                                        <span>
                                            each
                                        </span>
                                    </div>
                                </div>

                                {{-- QUANTITY --}}
                                <div class="co-product-quantity">
                                    <span>
                                        Qty
                                    </span>
                                    <strong>
                                        {{ $item->quantity }}
                                    </strong>
                                </div>

                                {{-- SUBTOTAL --}}
                                <div class="co-product-subtotal">
                                    <span>
                                        Subtotal
                                    </span>
                                    <strong>
                                        RM
                                        {{
                                            number_format(
                                                $item->product->price *
                                                $item->quantity,
                                                2
                                            )
                                        }}
                                    </strong>
                                </div>
                            </div>
                        @endforeach

                    </div>
                </section>

                {{-- =============================================
                     PAYMENT METHOD
                ============================================== --}}

                <section class="co-card">

                    <div class="co-section-heading">

                        <div class="co-section-number">
                            3
                        </div>


                        <div>

                            <span class="co-section-label">
                                Payment
                            </span>

                            <h2>
                                Payment Method
                            </h2>

                        </div>

                    </div>


                    <p class="co-payment-description">
                        Complete your payment securely using FPX Online Banking.
                    </p>



                    <div class="co-payment-options">


                        {{-- FPX --}}

                        <label
                            class="co-payment-option"
                            for="payment_fpx"
                        >
                            <input
                                type="radio"
                                name="payment_method_selector"
                                id="payment_fpx"
                                value="fpx"
                                checked
                            >
                            <span class="co-payment-radio"></span>


                            <div class="co-payment-details">

                                <div class="co-payment-title">

                                    <strong>
                                        FPX Online Banking
                                    </strong>

                                    <span class="co-recommended">
                                        Recommended
                                    </span>

                                </div>
                                <p>
                                    Pay securely using Malaysian
                                    online banking.
                                </p>

                            </div>


                            <div class="co-payment-logo co-fpx-logo">
                                FPX
                            </div>

                        </label>
                    </div>

                </section>

            </div>



            {{-- =================================================
                 RIGHT COLUMN - SUMMARY
            ================================================== --}}

            <aside class="co-summary-card">


                <div class="co-summary-header">

                    <span>
                        Order Overview
                    </span>

                    <h2>
                        Order Summary
                    </h2>

                </div>



                <div class="co-summary-body">


                    <div class="co-summary-row">

                        <span>
                            Merchandise Subtotal
                        </span>

                        <strong>
                            RM {{ number_format($subtotal, 2) }}
                        </strong>

                    </div>



                    <div class="co-summary-row">

                        <span>
                            Shipping Fee
                        </span>

                        <strong>
                            RM {{ number_format($shipping, 2) }}
                        </strong>

                    </div>



                    <div class="co-summary-divider"></div>



                    <div class="co-summary-total">

                        <span>
                            Total Payment
                        </span>


                        <strong>

                            <span class="co-total-currency">
                                RM
                            </span>

                            {{ number_format($total, 2) }}

                        </strong>

                    </div>



                    <button
                        type="button"
                        class="co-place-order"
                        id="placeOrderBtn"
                    >

                        <span>
                            Proceed to Payment
                        </span>

                        <span>
                            →
                        </span>

                    </button>



                    <p class="co-order-note">

                        By placing your order,
                        you confirm that your delivery
                        and payment information is correct.

                    </p>

                </div>

            </aside>

        </div>

    </div>

</div>
<script>
    const selectedIds = @json($selectedIds);

    const checkoutToken = @json($checkoutToken);

    const placeOrderBtn =
        document.getElementById('placeOrderBtn');

    if (!selectedIds) {
        window.location.href =
            '{{ url("/customer/cart") }}';
    }

    placeOrderBtn.addEventListener('click', function () {

        if (placeOrderBtn.disabled) {
            return;
        }

        const shippingAddress = document
            .getElementById('shipping_address')
            .value.trim();

        if (!shippingAddress) {
            alert(
                'Please update your shipping address before checkout.'
            );

            return;
        }

        const selectedPayment = document.querySelector(
            'input[name="payment_method_selector"]:checked'
        );

        if (
            !selectedPayment ||
            selectedPayment.value !== 'fpx'
        ) {
            alert('Please select FPX Online Banking.');
            return;
        }

        placeOrderBtn.disabled = true;

        placeOrderBtn.innerHTML =
            '<span>Connecting to Payment Gateway...</span>';

        const form = document.createElement('form');

        form.method = 'POST';

        form.action =
            '{{ url("/customer/placeOrder") }}';

        const fields = {
            '_token': @json(csrf_token()),
            'selected_ids': selectedIds,
            'payment_method': 'fpx',
            'shipping_address': shippingAddress,
            'checkout_token': checkoutToken
        };

        Object.entries(fields).forEach(([name, value]) => {

            const input = document.createElement('input');

            input.type = 'hidden';
            input.name = name;
            input.value = value;

            form.appendChild(input);
        });

        document.body.appendChild(form);

        form.submit();
    });

    window.addEventListener('pageshow', function () {

        placeOrderBtn.disabled = false;

        placeOrderBtn.innerHTML =
            '<span>Proceed to Payment</span><span>→</span>';
    });
</script>
</body>
</html>