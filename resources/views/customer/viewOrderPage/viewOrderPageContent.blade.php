<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Winsoft Solutions</title>
    <link href="{{ $versionedAsset('css/customer.css') }}" rel="stylesheet"/>
</head>
<body>
<div class="account-page {{ $activeTheme === 'corporate' ? 'cp-account-page' : ($activeTheme === 'minimalist' ? 'ml-account-page' : '') }}">
    <div class="account-container">
        @if($activeTheme === 'corporate')
            <div class="cp-portal-breadcrumb">
                <a href="{{ url('/customerHomePage') }}">Home</a>
                <i class="fas fa-chevron-right"></i>
                <span>Client Portal</span>
            </div>
        @endif
        
        <div class="account-page-header">
            @if($activeTheme === 'minimalist')
                <span class="account-eyebrow">YOUR COLLECTION</span>
                <h1>Your purchases.</h1>
                <p>Rediscover the essentials you have chosen.</p>
            @else
                <span class="account-eyebrow">Account</span>
                <h1>My Purchase</h1>
                <p>Track your orders, payment status and delivery progress.</p>
            @endif
        </div>

        <div class="account-layout">

            {{-- Sidebar --}}
            <aside class="account-sidebar">
                <div class="account-user-card">
                    <div class="account-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="account-user-info">
                        <strong>{{ $customer->name }}</strong>
                        <span>{{ $customer->maskedEmail() }}</span>
                    </div>
                </div>

                <nav class="account-menu">
                    <a href="{{ url('/customer/profile') }}">
                        <span class="account-menu-icon"><i class="fas fa-user"></i></span>
                        <div>
                            <strong>My Account</strong>
                            <span>Personal information</span>
                        </div>
                    </a>

                    <a href="{{ url('/customer/order') }}" class="active">
                        <span class="account-menu-icon"><i class="fas fa-shopping-bag"></i></span>
                        <div>
                            <strong>My Purchase</strong>
                            <span>Orders and purchases</span>
                        </div>
                    </a>

                    <a href="{{ url('/customer/serviceRequests') }}">
                        <span class="account-menu-icon"><i class="fas fa-screwdriver-wrench"></i></span>
                        <div>
                            <strong>Service Requests</strong>
                            <span>Repair and support</span>
                        </div>
                    </a>
                </nav>
            </aside>

            {{-- Main --}}
            <main class="account-content">
                <section class="purchase-main-card">
                    @if(session('success'))
                        <div style="
                            padding: 15px;
                            margin-bottom: 20px;
                            border-radius: 8px;
                            background: #f0fdf4;
                            border: 1px solid #bbf7d0;
                            color: #166534;
                        ">
                            <i class="fas fa-check-circle"></i>
                            {{ session('success') }}
                        </div>
                    @endif

                    @if(session('error'))
                        <div style="
                            padding: 15px;
                            margin-bottom: 20px;
                            border-radius: 8px;
                            background: #fff1f0;
                            border: 1px solid #ffd1cc;
                            color: #b42318;
                        ">
                            <i class="fas fa-circle-exclamation"></i>
                            {{ session('error') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div style="
                            background: #fee2e2;
                            color: #991b1b;
                            padding: 12px;
                            margin-bottom: 15px;
                            border-radius: 6px;
                        ">

                            @foreach($errors->all() as $error)

                                <p>{{ $error }}</p>

                            @endforeach

                        </div>
                    @endif

                    <div class="purchase-header">
                        <div>
                            <span class="purchase-label">Order Management</span>
                            <h2>My Orders</h2>
                            <p>Check the latest status of your purchases.</p>
                        </div>
                    </div>
                    
                    {{-- Tabs --}}

                    @php
                        $purchaseTabs = [
                            'all' => 'All',
                            'to_pay' => 'To Pay',
                            'to_ship' => 'To Ship',
                            'to_receive' => 'To Receive',
                            'completed' => 'Completed',
                            'cancelled' => 'Cancelled',
                            'refunds' => 'Refunds'
                        ];

                        $activePurchaseTab = in_array(
                            $current_status,
                            ['payment_review', 'on_hold'],
                            true
                        )
                            ? 'all'
                            : $current_status;
                    @endphp

                    <div class="purchase-tabs purchase-tabs-compact">

                        @foreach($purchaseTabs as $key => $label)

                            <a
                                href="{{ url('/customer/order?status=' . $key) }}"
                                class="purchase-tab {{
                                    $activePurchaseTab === $key
                                        ? 'active'
                                        : ''
                                }}"
                                @if($activePurchaseTab === $key)
                                    aria-current="page"
                                @endif
                            >

                                {{ $label }}

                                @if(
                                    in_array($key, [
                                        'to_pay',
                                        'to_ship',
                                        'to_receive'
                                    ], true) &&
                                    ($counts[$key] ?? 0) > 0
                                )

                                    <span class="purchase-count">
                                        {{ $counts[$key] }}
                                    </span>

                                @endif

                            </a>

                        @endforeach

                    </div>

                    {{-- Orders Requiring Attention --}}

                    @if(
                        $current_status === 'all' &&
                        (
                            ($counts['payment_review'] ?? 0) > 0 ||
                            ($counts['on_hold'] ?? 0) > 0
                        )
                    )

                        <div class="purchase-attention-notice">

                            <strong>
                                <i class="fas fa-info-circle"></i>
                                Orders requiring attention
                            </strong>

                            <p>
                                Some of your orders are awaiting
                                verification or are currently on hold.
                            </p>

                            <div class="purchase-attention-links">

                                @if(($counts['payment_review'] ?? 0) > 0)

                                    <a href="{{ url('/customer/order?status=payment_review') }}">
                                        Awaiting verification
                                        ({{ $counts['payment_review'] }})
                                    </a>

                                @endif

                                @if(($counts['on_hold'] ?? 0) > 0)

                                    <a href="{{ url('/customer/order?status=on_hold') }}">
                                        On hold
                                        ({{ $counts['on_hold'] }})
                                    </a>

                                @endif

                            </div>

                        </div>

                    @elseif(
                        in_array(
                            $current_status,
                            ['payment_review', 'on_hold'],
                            true
                        )
                    )

                        <div class="purchase-attention-notice">

                            <strong>

                                @if($current_status === 'payment_review')

                                    Showing orders awaiting verification

                                @else

                                    Showing orders currently on hold

                                @endif

                            </strong>

                            <div class="purchase-attention-links">

                                <a href="{{ url('/customer/order?status=all') }}">
                                    View all orders
                                </a>

                            </div>

                        </div>

                    @endif

                    {{-- Orders --}}
                    <div class="purchase-orders">
                        @if(count($orders) > 0)

                            @foreach($orders as $order)

                                @php
                                    $statusClass = '';
                                    $statusText = '';

                                    $latestPayment = $order->latestPayment;

                                    $checkedAt = $orderStatusCheckedAt ?? now();

                                    $orderNotice = $order->orderStatusNotice($checkedAt);

                                    $hasBlockingRefund = $order->refunds->contains(
                                        function ($refund) {

                                            return in_array(
                                                $refund->status,
                                                [
                                                    'requested',
                                                    'approved',
                                                    'processing',
                                                    'failed',
                                                    'completed'
                                                ],
                                                true
                                            );

                                        }
                                    );

                                    $isFulfilmentOnHold =
                                        in_array(
                                            $order->status,
                                            ['pending', 'processing'],
                                            true
                                        ) &&
                                        $order->payment_status === 'paid' &&
                                        (
                                            $hasBlockingRefund ||
                                            $order->requires_fulfilment_review ||
                                            $order->stock_released_at !== null
                                        );

                                    $isPayableOrder =
                                        $order->status === 'pending' &&
                                        in_array(
                                            $order->payment_status,
                                            ['unpaid', 'failed'],
                                            true
                                        ) &&
                                        !$order->stock_released_at &&
                                        $latestPayment &&
                                        $latestPayment->status === 'pending' &&
                                        $latestPayment->gateway_status === 'due' &&
                                        $latestPayment->payment_url !== null &&
                                        $latestPayment->payment_url !== '' &&
                                        (
                                            !$latestPayment->expires_at ||
                                            $latestPayment->expires_at->gt($checkedAt)
                                        );

                                    if ($order->payment_status === 'refunded') {

                                        $statusClass = 'purchase-status-refunded';
                                        $statusText = 'Refunded';

                                    } elseif ($order->status === 'cancelled') {

                                        $statusClass = 'purchase-status-cancelled';
                                        $statusText = 'Cancelled';

                                    } elseif ($isPayableOrder) {

                                        $statusClass = 'purchase-status-pay';
                                        $statusText = 'To Pay';

                                    } elseif (
                                        $order->status === 'pending' &&
                                        in_array(
                                            $order->payment_status,
                                            ['unpaid', 'failed'],
                                            true
                                        )
                                    ) {

                                        $statusClass = 'purchase-status-pay';
                                        $statusText = 'Awaiting Verification';

                                    } elseif (
                                        in_array(
                                            $order->status,
                                            ['pending', 'processing'],
                                            true
                                        ) &&
                                        $order->payment_status === 'paid' &&
                                        !$order->stock_released_at
                                    ) {

                                        $statusClass = 'purchase-status-ship';
                                        $statusText = 'To Ship';

                                    } elseif (
                                        in_array(
                                            $order->status,
                                            ['shipped', 'delivered'],
                                            true
                                        ) &&
                                        $order->payment_status === 'paid'
                                    ) {

                                        $statusClass = 'purchase-status-receive';
                                        $statusText = 'To Receive';

                                    } elseif (
                                        $order->status === 'completed' &&
                                        $order->payment_status === 'paid'
                                    ) {

                                        $statusClass = 'purchase-status-completed';
                                        $statusText = 'Completed';

                                    } else {

                                        $statusClass = 'purchase-status-pay';
                                        $statusText = 'Needs Review';

                                    }

                                    if ($orderNotice) {
                                        $statusText = $orderNotice['label'];
                                    }

                                    if ($isFulfilmentOnHold) {

                                        $statusClass = 'purchase-status-pay';

                                        $statusText = 'On Hold';

                                    }

                                    $orderItems = json_decode(
                                        $order->order_items,
                                        true
                                    );
                                @endphp

                                <article class="purchase-order-card">

                                    <div class="purchase-order-header">
                                        <div>
                                            <strong>Order #{{ $order->order_id }}</strong>
                                            <span>{{ date('d M Y, H:i', strtotime($order->created_at)) }}</span>
                                        </div>

                                        <span class="purchase-status {{ $statusClass }}">{{ $statusText }}</span>
                                    </div>

                                    <div class="purchase-product-list">
                                        @if($orderItems && count($orderItems) > 0)

                                            @foreach($orderItems as $item)
                                                @php
                                                    $product = App\Models\tbl_product::find($item['product_id']);
                                                @endphp

                                                <div class="purchase-product-item">

                                                    <a href="{{ url('/customer/product/'.$item['product_id']) }}" class="purchase-product-image">
                                                        @if($product && $product->image)
                                                            <img src="{{ asset($product->image) }}" alt="{{ $item['product_name'] }}">
                                                        @else
                                                            <div class="purchase-product-placeholder">No Image</div>
                                                        @endif
                                                    </a>

                                                    <div class="purchase-product-info">
                                                        <a href="{{ url('/customer/product/'.$item['product_id']) }}" class="purchase-product-name">
                                                            {{ $item['product_name'] }}
                                                        </a>
                                                        <span>Quantity: x{{ $item['quantity'] }}</span>
                                                    </div>

                                                    <div class="purchase-product-price">
                                                        <span>Unit Price</span>
                                                        <strong>RM {{ number_format($item['unit_price'], 2) }}</strong>
                                                    </div>

                                                </div>
                                            @endforeach

                                        @endif
                                    </div>

                                    <div class="purchase-order-footer">
                                        @if($isFulfilmentOnHold)

                                            <div class="purchase-actions">

                                                <p style="color: #b45309;">

                                                    <i class="fas fa-clock"></i>

                                                    @if($hasBlockingRefund)

                                                        Order fulfilment is temporarily
                                                        suspended due to a refund request
                                                        or refund record requiring review.

                                                    @elseif($order->requires_fulfilment_review)

                                                        This order is awaiting payment
                                                        verification.

                                                    @else

                                                        This order is awaiting further review.

                                                    @endif

                                                </p>

                                            </div>

                                        @endif
                                        
                                        @if(
                                            $order->status === 'cancelled' ||
                                            $order->payment_status === 'refunded'
                                        )

                                            <div class="purchase-actions">

                                                <p style="color: {{
                                                    $order->payment_status === 'paid'
                                                        ? '#b45309'
                                                        : (
                                                            $order->payment_status === 'refunded'
                                                                ? '#166534'
                                                                : '#64748b'
                                                        )
                                                }};">

                                                    {{ $orderNotice['message']
                                                        ?? 'This order has been cancelled.' }}

                                                </p>

                                            </div>

                                        @endif
                                        <div class="purchase-total">
                                            <span>Order Total</span>
                                            <strong>RM {{ number_format($order->total_price, 2) }}</strong>
                                        </div>
                                        @if(
                                            $order->status === 'pending' &&
                                            in_array($order->payment_status, ['unpaid', 'failed']) &&
                                            $order->payment_method === 'fpx'
                                        )

                                            @php
                                                $payment = $order->latestPayment;

                                                $cancellationStage = $payment->gateway_status ?? null;

                                                $isCancellationPending = in_array(
                                                    $cancellationStage,
                                                    [
                                                        'cancellation_requested',
                                                        'cancellation_verifying',
                                                        'deleted'
                                                    ],
                                                    true
                                                );

                                                $canResumePayment =
                                                    $isPayableOrder &&
                                                    $payment &&
                                                    $payment->status === 'pending' &&
                                                    $payment->gateway_status === 'due' &&
                                                    $payment->gateway === 'billplz' &&
                                                    $payment->gateway_environment === 'sandbox' &&
                                                    $payment->payment_url &&
                                                    parse_url(
                                                        $payment->payment_url,
                                                        PHP_URL_SCHEME
                                                    ) === 'https' &&
                                                    parse_url(
                                                        $payment->payment_url,
                                                        PHP_URL_HOST
                                                    ) === 'www.billplz-sandbox.com' &&
                                                    (
                                                        !$payment->expires_at ||
                                                        $payment->expires_at->isFuture()
                                                    );
                                            @endphp

                                            <div class="purchase-actions">

                                                @if($canResumePayment)
                                                    <p data-payment-pending-message>
                                                        Your order is awaiting payment.
                                                    </p>
                                                    @if($payment->expires_at)
                                                        <p style="
                                                            color: #b45309;
                                                            font-size: 13px;
                                                            margin-bottom: 10px;
                                                        ">
                                                            <i class="fas fa-clock"></i>

                                                            Payment expires in:

                                                            <strong
                                                                class="payment-countdown"
                                                                data-expires-at="{{
                                                                    $payment->expires_at->timestamp
                                                                }}"
                                                            >
                                                                Calculating...
                                                            </strong>

                                                        </p>

                                                    @endif
                                                    <a
                                                        href="{{ $payment->payment_url }}"
                                                        class="purchase-received-btn"
                                                        style="text-decoration: none;"
                                                    >
                                                        <i class="fas fa-credit-card"></i>
                                                        Pay Now
                                                    </a>
                                                
                                                    @elseif($isCancellationPending)

                                                        <div style="
                                                            background: #fffbeb;
                                                            border: 1px solid #fde68a;
                                                            border-radius: 8px;
                                                            padding: 12px;
                                                            margin-bottom: 10px;
                                                            color: #92400e;
                                                            font-size: 13px;
                                                        ">

                                                            @if(!$payment?->gateway_bill_id)

                                                                <strong>
                                                                    <i class="fas fa-exclamation-circle"></i>
                                                                    Cancellation Requires Review
                                                                </strong>

                                                                <p style="margin: 6px 0 0;">
                                                                    This order requires further review.
                                                                    Please contact customer support for
                                                                    assistance.
                                                                </p>

                                                            @elseif($cancellationStage === 'cancellation_requested')

                                                                <strong>
                                                                    <i class="fas fa-clock"></i>
                                                                    Cancellation Request Received
                                                                </strong>

                                                                <p style="margin: 6px 0 0;">
                                                                    Your cancellation request has been
                                                                    recorded. Your order is not yet
                                                                    confirmed as cancelled.
                                                                </p>

                                                            @elseif($cancellationStage === 'cancellation_verifying')

                                                                <strong>
                                                                    <i class="fas fa-clock"></i>
                                                                    Cancellation Under Verification
                                                                </strong>

                                                                <p style="margin: 6px 0 0;">
                                                                    Your cancellation is currently
                                                                    awaiting verification.
                                                                    Please wait for confirmation.
                                                                </p>

                                                            @elseif($cancellationStage === 'deleted')

                                                                <strong>
                                                                    <i class="fas fa-check-circle"></i>
                                                                    Awaiting Final Order Confirmation
                                                                </strong>

                                                                <p style="margin: 6px 0 0;">
                                                                    Your cancellation is awaiting
                                                                    final order confirmation.
                                                                </p>

                                                            @endif

                                                        </div>

                                                    @elseif($orderNotice)

                                                        <p style="color: #b45309;">
                                                            <i class="fas fa-clock"></i>

                                                            {{ $orderNotice['message'] }}
                                                        </p>

                                                    @else

                                                        <div style="
                                                            background: #f8fafc;
                                                            border: 1px solid #e2e8f0;
                                                            border-radius: 8px;
                                                            padding: 12px;
                                                            margin-bottom: 10px;
                                                            font-size: 13px;
                                                            color: #475569;
                                                        ">

                                                            <strong>
                                                                <i class="fas fa-exclamation-circle"></i>
                                                                Order Requires Attention
                                                            </strong>

                                                            <p style="margin: 6px 0 0;">
                                                                Your payment link is currently unavailable.
                                                                Please do not submit another order.
                                                                Contact customer support if the issue persists.
                                                            </p>

                                                        </div>

                                                    @endif

                                                @if($payment && $payment->gateway_bill_id)

                                                    <form
                                                        method="POST"
                                                        action="{{ route(
                                                            'customer.payment.check',
                                                            $order->order_id
                                                        ) }}"
                                                        style="margin-top: 10px;"
                                                    >

                                                        @csrf

                                                        <button
                                                            type="submit"
                                                            class="purchase-received-btn"
                                                            style="background: #475569;"
                                                        >
                                                            <i class="fas fa-sync-alt"></i>

                                                            {{ $isCancellationPending
                                                                ? 'Check Latest Status'
                                                                : 'Check Payment Status' }}
                                                        </button>

                                                    </form>
                                                    @if($canResumePayment)
                                                        <form
                                                            method="POST"
                                                            action="{{ route(
                                                                'customer.payment.cancel',
                                                                $order->order_id
                                                            ) }}"
                                                            style="margin-top: 10px;"
                                                            onsubmit="return confirm(
                                                                'Are you sure you want to request cancellation? Your order will only be cancelled after verification.'
                                                            );"
                                                            data-hide-on-expiry
                                                        >
                                                            @csrf
                                                            <button
                                                                type="submit"
                                                                class="purchase-received-btn"
                                                                style="
                                                                    background: transparent;
                                                                    border: 1px solid #dc2626;
                                                                    color: #dc2626;
                                                                "
                                                            >
                                                                <i class="fas fa-times-circle"></i>
                                                                Request Cancellation
                                                            </button>
                                                        </form>
                                                    @endif
                                                    @if(
                                                        $payment &&
                                                        $payment->gateway_status === 'cancellation_requested' &&
                                                        $order->status === 'pending' &&
                                                        in_array($order->payment_status, ['unpaid', 'failed'], true)
                                                    )

                                                        <form
                                                            method="POST"
                                                            action="{{ route(
                                                                'customer.payment.processCancellation',
                                                                $order->order_id
                                                            ) }}"
                                                            style="margin-top: 10px;"
                                                        >

                                                            @csrf

                                                            <button
                                                                type="submit"
                                                                class="purchase-received-btn"
                                                                style="background: #b45309;"
                                                            >
                                                                <i class="fas fa-sync-alt"></i>
                                                                Continue Cancellation
                                                            </button>

                                                        </form>

                                                    @endif
                                                    @if(
                                                        $payment &&
                                                        $payment->gateway_status === 'deleted' &&
                                                        $order->status === 'pending' &&
                                                        in_array(
                                                            $order->payment_status,
                                                            ['unpaid', 'failed'],
                                                            true
                                                        )
                                                    )

                                                        <form
                                                            method="POST"
                                                            action="{{ route(
                                                                'customer.payment.confirmCancellation',
                                                                $order->order_id
                                                            ) }}"
                                                            style="margin-top: 10px;"
                                                        >

                                                            @csrf

                                                            <button
                                                                type="submit"
                                                                class="purchase-received-btn"
                                                                style="background: #b45309;"
                                                            >
                                                                <i class="fas fa-check-circle"></i>
                                                                Confirm Order Cancellation
                                                            </button>

                                                        </form>
                                                    @endif
                                                    
                                                @endif
                                            </div>

                                        @endif

                                        @if(in_array($order->status, ['shipped', 'delivered']))
                                            <div class="purchase-actions">
                                                <p>Confirm receipt after you have checked the received items.</p>
                                                <button type="button" class="purchase-received-btn" onclick="markAsReceived({{ $order->order_id }})">
                                                    <i class="fas fa-check"></i> Received
                                                </button>
                                            </div>
                                        @endif
                                        @include('shared.orderPayment.refundRequest', [
                                            'order' => $order
                                        ])
                                        @include('shared.orderPayment.orderDocuments', [
                                            'order' => $order
                                        ])
                                    </div>

                                </article>

                            @endforeach

                            <div class="purchase-pagination">
                                {{ $orders->appends(['status' => $current_status])->links() }}
                            </div>

                        @else

                            <div class="purchase-empty">
                                <div class="purchase-empty-icon">
                                    <i class="fas fa-shopping-bag"></i>
                                </div>
                                <span>No Orders</span>
                                <h3>No orders found</h3>
                                <p>You don't have any orders under this category yet.</p>
                                <a href="{{ url('/customer/shop') }}">Explore Products →</a>
                            </div>

                        @endif
                    </div>

                </section>
            </main>

        </div>
    </div>
</div>

<script>
    function markAsReceived(orderId) {
        if(confirm('Confirm that you have received this order?')) {
            fetch('{{ url("/customer/order/updateOrderStatus") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    order_id: orderId,
                    action: 'received'
                })
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                alert('Something went wrong. Please try again.');
                console.error('Error:', error);
            });
        }
    }

    function updatePaymentCountdowns() {

        document.querySelectorAll(
            '.payment-countdown'
        ).forEach(element => {

            const expiresAt =
                Number(element.dataset.expiresAt) * 1000;

            const remaining = Math.max(
                0,
                Math.ceil(
                    (expiresAt - Date.now()) / 1000
                )
            );

            if (remaining <= 0) {

                element.textContent =
                    'Expired — Awaiting Verification';

                const actions = element.closest(
                    '.purchase-actions'
                );

                const orderCard = element.closest(
                    '.purchase-order-card'
                );

                const paymentLink = actions?.querySelector(
                    'a.purchase-received-btn'
                );

                if (paymentLink) {
                    paymentLink.remove();
                }

                // Remove expired actions
                actions?.querySelectorAll(
                    '[data-hide-on-expiry]'
                ).forEach(item => {

                    item.remove();

                });

                // Update order status badge
                const statusBadge = orderCard?.querySelector(
                    '.purchase-status'
                );

                if (statusBadge) {

                    statusBadge.textContent =
                        'Awaiting Verification';

                }

                // Update the order message
                const pendingMessage = actions?.querySelector(
                    '[data-payment-pending-message]'
                );

                if (pendingMessage) {

                    pendingMessage.textContent =
                        'The payment window has expired. Refresh the order list for the latest status.';

                }

                return;
            }

            const minutes = Math.floor(
                remaining / 60
            );

            const seconds = remaining % 60;

            element.textContent =
                String(minutes).padStart(2, '0') +
                ':' +
                String(seconds).padStart(2, '0');
        });
    }

    updatePaymentCountdowns();

    setInterval(
        updatePaymentCountdowns,
        1000
    );
</script>
</body>
</html>