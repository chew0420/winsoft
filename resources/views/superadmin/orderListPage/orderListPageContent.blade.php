<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Winsoft Solutions</title>
    <link href="/css/superadmin.css" rel="stylesheet"/>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
@php
    $statusLabels = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled'
    ];

    $statusColors = [
        'pending' => 'orange',
        'processing' => 'blue',
        'shipped' => 'purple',
        'delivered' => 'cyan',
        'completed' => 'green',
        'cancelled' => 'red'
    ];

    $paymentLabels = [
        'fpx' => 'FPX Online Banking',
        'cod' => 'Cash on Delivery',
        'online_banking' => 'Online Banking',
        'cash_on_delivery' => 'Cash on Delivery',
        'credit_card' => 'Credit Card',
        'e_wallet' => 'E-Wallet'
    ];

    $orderSteps = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'completed' => 'Completed'
    ];

    $baseUrl = '/superadmin/orderList';
@endphp

<main class="main-content pm-page om-page">
    @foreach(['success', 'error'] as $type)
        @if(session()->has($type))
            <div class="alert alert-{{ $type === 'success' ? 'success' : 'danger' }} alert-dismissible fade show">
                {{ session()->get($type) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
    @endforeach

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="pm-breadcrumb">
        <a href="{{ url('/superadminHomePage') }}">Dashboard</a>
        <i class="bi bi-chevron-right"></i>
        <span>Order Management</span>
    </div>

    <section class="pm-banner">
        <div>
            <span class="pm-eyebrow">BUSINESS MANAGEMENT</span>
            <h1>Order Management</h1>
            <p>Monitor customer orders, manage shipments and track order fulfilment.</p>
        </div>
        <i class="bi bi-cart3 pm-banner-icon"></i>
    </section>

    <div class="pm-stats-grid">
        @foreach([
            ['Total Orders', 'all', 'bi-bag', 'dark', 'All customer orders'],
            ['Awaiting Shipment', 'to_ship', 'bi-box-seam', 'orange', 'Pending and processing orders'],
            ['In Delivery', 'to_receive', 'bi-truck', 'blue', 'Shipped and delivered orders'],
            ['Completed Orders', 'completed', 'bi-check-circle', 'green', 'Successfully completed orders']
        ] as $stat)
            <a href="{{ url($baseUrl).'?'.http_build_query(['status' => $stat[1]]) }}" class="pm-stat-card om-stat-link">
                <div class="pm-stat-header">
                    <span>{{ $stat[0] }}</span>
                    <div class="pm-stat-icon pm-{{ $stat[3] }}"><i class="bi {{ $stat[2] }}"></i></div>
                </div>
                <h3>{{ number_format($counts[$stat[1]]) }}</h3>
                <small>{{ $stat[4] }}</small>
            </a>
        @endforeach
    </div>

    <section class="pm-card">
        <div class="pm-card-header">
            <div>
                <h2>Customer Orders</h2>
                <p>Review order details and manage fulfilment progress.</p>
            </div>
            <span class="om-record-label"><i class="bi bi-receipt"></i> {{ $counts['all'] }} total orders</span>
        </div>

        <form method="get" action="{{ url($baseUrl) }}" class="om-filter-bar">
            <input type="hidden" name="status" value="{{ $current_status }}">

            <div class="pm-search">
                <i class="bi bi-search"></i>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search order ID, customer or tracking..." aria-label="Search orders">
            </div>

            <select name="payment_method" class="form-select" aria-label="Payment method filter">
                <option value="all">All Payment Methods</option>
                @foreach($paymentMethods as $method)
                    <option value="{{ $method }}" @selected($currentPaymentMethod === $method)>
                        {{ $paymentLabels[$method] ?? ucwords(str_replace('_', ' ', $method)) }}
                    </option>
                @endforeach
            </select>

            <select name="payment_status" class="form-select" aria-label="Payment status filter">
                <option value="all">All Payment Statuses</option>
                @foreach($paymentStatuses as $payment)
                    <option value="{{ $payment }}" @selected($currentPaymentStatus === $payment)>{{ ucfirst($payment) }}</option>
                @endforeach
            </select>

            <button type="submit" class="pm-primary-btn">Search</button>
            <a href="{{ url($baseUrl) }}" class="pm-outline-btn"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
        </form>

        <div class="om-tabs">
            @foreach([
                'all' => 'All Orders',
                'to_pay' => 'To Pay',
                'to_ship' => 'To Ship',
                'to_receive' => 'To Receive',
                'pending' => 'Pending',
                'processing' => 'Processing',
                'shipped' => 'Shipped',
                'delivered' => 'Delivered',
                'completed' => 'Completed',
                'cancelled' => 'Cancelled'
            ] as $value => $label)
                <a href="{{ url($baseUrl).'?'.http_build_query(['status' => $value, 'search' => $search, 'payment_method' => $currentPaymentMethod, 'payment_status' => $currentPaymentStatus]) }}" class="om-tab {{ $current_status === $value ? 'active' : '' }}">
                    {{ $label }} <span>{{ $counts[$value] }}</span>
                </a>
            @endforeach
        </div>

        <div class="pm-result-bar">
            Showing {{ $orders->firstItem() ?? 0 }} - {{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }} orders
        </div>

        <div class="table-responsive">
            <table class="table pm-table om-table align-middle">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>Order Status</th>
                        <th>Tracking Number</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>
                                <div class="om-order-info">
                                    <strong>#{{ $order->order_id }}</strong>
                                    <small>{{ $order->created_at?->format('d M Y') ?? '-' }}</small>
                                    <small>{{ $order->created_at?->format('h:i A') }}</small>
                                </div>
                            </td>

                            <td>
                                <div class="om-customer">
                                    <div class="om-avatar">{{ mb_strtoupper(mb_substr($order->customer_name, 0, 1)) }}</div>
                                    <div class="om-customer-info">
                                        <strong>{{ $order->customer_name }}</strong>
                                        <small>{{ $order->customer_email ?? 'Email unavailable' }}</small>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <strong class="pm-price">RM {{ number_format($order->total_price, 2) }}</strong>
                                <small class="om-table-caption">{{ count($order->display_items) }} product line(s)</small>
                            </td>

                            <td>
                                <div class="om-payment-info">
                                    <strong>{{ $paymentLabels[$order->payment_method] ?? strtoupper($order->payment_method ?? '-') }}</strong>
                                    <span class="pm-status pm-{{ $order->payment_status === 'paid' ? 'green' : 'orange' }}">
                                        {{ ucfirst($order->payment_status ?? 'Unknown') }}
                                    </span>
                                </div>
                            </td>

                            <td>
                                <span class="pm-status pm-{{ $statusColors[$order->status] ?? 'dark' }}">
                                    <span></span>{{ $statusLabels[$order->status] ?? ucfirst($order->status) }}
                                </span>
                            </td>

                            <td>
                                @if($order->tracking_number)
                                    <span class="om-tracking-number">{{ $order->tracking_number }}</span>
                                @else
                                    <span class="om-muted">Not assigned</span>
                                @endif
                            </td>

                            <td>
                                <button type="button" class="pm-outline-btn" data-bs-toggle="modal" data-bs-target="#orderModal{{ $order->order_id }}">
                                    <i class="bi bi-eye"></i> View Order
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="pm-empty">
                                    <i class="bi bi-bag"></i>
                                    <h3>No orders found</h3>
                                    <p>Customer orders will appear here when available.</p>
                                    <a href="{{ url($baseUrl) }}" class="pm-outline-btn">Clear Filters</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="pm-pagination">
                @if($orders->onFirstPage())
                    <span class="pm-outline-btn pm-disabled">Previous</span>
                @else
                    <a href="{{ $orders->previousPageUrl() }}" class="pm-outline-btn"><i class="bi bi-chevron-left"></i> Previous</a>
                @endif

                <span>Page {{ $orders->currentPage() }} of {{ $orders->lastPage() }}</span>

                @if($orders->hasMorePages())
                    <a href="{{ $orders->nextPageUrl() }}" class="pm-outline-btn">Next <i class="bi bi-chevron-right"></i></a>
                @else
                    <span class="pm-outline-btn pm-disabled">Next</span>
                @endif
            </div>
        @endif
    </section>

    <div class="om-notice">
        <i class="bi bi-info-circle"></i>
        <div>
            <strong>Order Processing</strong>
            <p>Payment information reflects the stored database status and is not independent confirmation of payment. Verify payment or Cash on Delivery arrangements before fulfilment.</p>
        </div>
    </div>
</main>

{{-- Order Details Modals --}}
@foreach($orders as $order)
    @php
        $currentStep = array_search($order->status, array_keys($orderSteps), true);

        $nextActions = match($order->status) {
            'pending' => ['processing' => 'Start Processing'],
            'processing' => ['shipped' => 'Ship Order'],
            'shipped' => ['delivered' => 'Mark as Delivered', 'shipped' => 'Update Tracking Number'],
            'delivered' => ['delivered' => 'Update Tracking Number'],
            default => []
        };

        $subtotal = collect($order->display_items)->sum(function($item) {
            return (float)($item['subtotal'] ?? (($item['unit_price'] ?? 0) * ($item['quantity'] ?? 0)));
        });

        $otherCharges = round((float)$order->total_price - $subtotal, 2);
    @endphp

    <div class="modal fade" id="orderModal{{ $order->order_id }}" tabindex="-1" aria-labelledby="orderTitle{{ $order->order_id }}" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content om-modal">
                <div class="modal-header">
                    <div>
                        <span class="om-modal-eyebrow">CUSTOMER ORDER</span>
                        <h5 class="modal-title" id="orderTitle{{ $order->order_id }}">Order #{{ $order->order_id }}</h5>
                        <small>{{ $order->created_at?->format('d M Y, h:i A') ?? '-' }}</small>
                    </div>

                    <span class="pm-status pm-{{ $statusColors[$order->status] ?? 'dark' }} ms-auto me-3">
                        <span></span>{{ $statusLabels[$order->status] ?? ucfirst($order->status) }}
                    </span>

                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body om-modal-body">
                    {{-- Order Progress --}}
                    <section class="om-detail-card">
                        <h3><i class="bi bi-signpost-split"></i> Order Progress</h3>

                        @if($order->status === 'cancelled')
                            <div class="om-inline-notice pm-red">
                                <i class="bi bi-x-circle"></i> This order has been cancelled.
                            </div>
                        @elseif($currentStep !== false)
                            <div class="om-stepper">
                                @foreach($orderSteps as $step => $label)
                                    @php
                                        $stepIndex = $loop->index;
                                        $stepClass = $stepIndex < $currentStep ? 'done' : ($stepIndex === $currentStep ? 'current' : '');
                                    @endphp

                                    <div class="om-step {{ $stepClass }}">
                                        <div class="om-step-circle">
                                            @if($stepIndex < $currentStep || $order->status === 'completed')
                                                <i class="bi bi-check-lg"></i>
                                            @else
                                                {{ $stepIndex + 1 }}
                                            @endif
                                        </div>
                                        <span>{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="om-muted mb-0">Order progress is unavailable for this status.</p>
                        @endif
                    </section>

                    <div class="om-details-grid">
                        {{-- Customer Information --}}
                        <section class="om-detail-card">
                            <h3><i class="bi bi-person"></i> Customer Information</h3>

                            <div class="om-detail-row">
                                <span>Customer Name</span>
                                <strong>{{ $order->customer_name }}</strong>
                            </div>

                            <div class="om-detail-row">
                                <span>Email Address</span>
                                <strong>{{ $order->customer_email ?? 'Not available' }}</strong>
                            </div>

                            <div class="om-detail-row">
                                <span>Phone Number</span>
                                <strong>{{ $order->customer_phone ?? 'Not available' }}</strong>
                            </div>

                            <div class="om-address">
                                <span>Shipping Address</span>
                                <p>{{ $order->shipping_address ?? 'No shipping address provided.' }}</p>
                            </div>
                        </section>

                        {{-- Payment Information --}}
                        <section class="om-detail-card">
                            <h3><i class="bi bi-credit-card"></i> Payment & Delivery</h3>

                            <div class="om-detail-row">
                                <span>Payment Method</span>
                                <strong>{{ $paymentLabels[$order->payment_method] ?? strtoupper($order->payment_method ?? '-') }}</strong>
                            </div>

                            <div class="om-detail-row">
                                <span>Recorded Payment Status</span>
                                <span class="pm-status pm-{{ $order->payment_status === 'paid' ? 'green' : 'orange' }}">
                                    {{ ucfirst($order->payment_status ?? 'Unknown') }}
                                </span>
                            </div>

                            <div class="om-detail-row">
                                <span>Tracking Number</span>
                                <strong>{{ $order->tracking_number ?? 'Not assigned' }}</strong>
                            </div>

                            <div class="om-payment-notice">
                                <i class="bi bi-info-circle"></i>
                                Payment status is currently based on the stored order record.
                            </div>
                        </section>
                    </div>

                    {{-- Purchased Items --}}
                    <section class="om-detail-card om-items-card">
                        <h3><i class="bi bi-box-seam"></i> Purchased Items</h3>

                        <div class="table-responsive">
                            <table class="table pm-table om-items-table align-middle">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Unit Price</th>
                                        <th>Quantity</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @forelse($order->display_items as $item)
                                        <tr>
                                            <td>
                                                <div class="om-item-product">
                                                    <div class="om-item-icon"><i class="bi bi-box-seam"></i></div>
                                                    <div>
                                                        <strong>{{ $item['product_name'] ?? 'Unknown Product' }}</strong>
                                                        <small>Product #{{ $item['product_id'] ?? '-' }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>RM {{ number_format((float)($item['unit_price'] ?? 0), 2) }}</td>
                                            <td>{{ $item['quantity'] ?? 0 }}</td>
                                            <td>RM {{ number_format((float)($item['subtotal'] ?? (($item['unit_price'] ?? 0) * ($item['quantity'] ?? 0))), 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4">
                                                <div class="pm-empty">
                                                    <i class="bi bi-box"></i>
                                                    <h3>Order items unavailable</h3>
                                                    <p>The original item information could not be displayed.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="om-price-summary">
                            @if(count($order->display_items) > 0)
                                <div>
                                    <span>Items Subtotal</span>
                                    <strong>RM {{ number_format($subtotal, 2) }}</strong>
                                </div>

                                <div>
                                    <span>Shipping / Adjustments</span>
                                    <strong>RM {{ number_format($otherCharges, 2) }}</strong>
                                </div>
                            @endif

                            <div class="om-total-price">
                                <span>Order Total</span>
                                <strong>RM {{ number_format($order->total_price, 2) }}</strong>
                            </div>
                        </div>
                    </section>

                    {{-- Order Management --}}
                    <section class="om-detail-card">
                        <h3><i class="bi bi-gear"></i> Order Management</h3>

                        @if(count($nextActions) > 0)
                            <form method="post" action="{{ url('/superadmin/orderList/updateOrderStatus/'.$order->order_id) }}" class="om-update-form">
                                @csrf
                                <input type="hidden" name="expected_status" value="{{ $order->status }}">

                                <div class="pm-form-grid">
                                    <div class="pm-form-group">
                                        <label for="orderAction{{ $order->order_id }}">Order Action <span>*</span></label>
                                        <select name="status" id="orderAction{{ $order->order_id }}" class="form-select om-action-select" required>
                                            @foreach($nextActions as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="pm-form-group om-tracking-group" @if($order->status === 'pending') hidden @endif>
                                        <label for="tracking{{ $order->order_id }}">Tracking Number <span>*</span></label>
                                        <input type="text" name="tracking_number" id="tracking{{ $order->order_id }}" class="form-control om-tracking-input" value="{{ $order->tracking_number }}" maxlength="100" placeholder="Enter tracking number" @if($order->status !== 'pending') required @else disabled @endif>
                                        <small>Enter the courier tracking number for this shipment.</small>
                                    </div>
                                </div>

                                <div class="om-action-description">
                                    <i class="bi bi-info-circle"></i>
                                    <span class="om-action-hint">Review the order before updating its status.</span>
                                </div>

                                <div class="om-form-actions">
                                    <button type="submit" class="pm-primary-btn"><i class="bi bi-check2"></i> Confirm Update</button>
                                </div>
                            </form>
                        @elseif($order->status === 'completed')
                            <div class="om-inline-notice pm-green">
                                <i class="bi bi-check-circle"></i> This order has been completed. No further status changes are allowed.
                            </div>
                        @elseif($order->status === 'cancelled')
                            <div class="om-inline-notice pm-red">
                                <i class="bi bi-x-circle"></i> This order is cancelled and cannot be processed.
                            </div>
                        @else
                            <div class="om-inline-notice pm-dark">
                                <i class="bi bi-info-circle"></i> No further actions are available.
                            </div>
                        @endif

                        @if($order->status === 'delivered')
                            <div class="om-inline-notice pm-blue mt-3">
                                <i class="bi bi-person-check"></i> Waiting for the customer to confirm receipt.
                            </div>
                        @endif
                    </section>
                </div>

                <div class="modal-footer">
                    <button type="button" class="pm-outline-btn" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endforeach

<script>
    (function() {
        const actionHints = {
            processing: 'Confirm the order and begin preparing the purchased products.',
            shipped: 'Confirm the tracking number before saving shipment information.',
            delivered: 'Confirm that the parcel has been delivered, or update its tracking information.'
        };

        document.querySelectorAll('.om-update-form').forEach(form => {
            const action = form.querySelector('.om-action-select');
            const trackingGroup = form.querySelector('.om-tracking-group');
            const trackingInput = form.querySelector('.om-tracking-input');
            const hint = form.querySelector('.om-action-hint');

            function updateOrderAction() {
                const requiresTracking = ['shipped', 'delivered'].includes(action.value);

                trackingGroup.hidden = !requiresTracking;
                trackingInput.required = requiresTracking;
                trackingInput.disabled = !requiresTracking;
                hint.textContent = actionHints[action.value] || 'Review the order before saving.';
            }

            action.addEventListener('change', updateOrderAction);

            form.addEventListener('submit', function(event) {
                if(!confirm('Are you sure you want to update this order?')) {
                    event.preventDefault();
                }
            });

            updateOrderAction();
        });
    })();
</script>
</body>
</html>