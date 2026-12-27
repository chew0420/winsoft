<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Winsoft Solutions</title>
    <link href="{{ $versionedAsset('css/superadmin.css') }}" rel="stylesheet"/>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
@php
    $orderLabels = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'refunded' => 'Refunded'
    ];

    $serviceLabels = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'in-progress' => 'In Progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled'
    ];

    $totalServices = array_sum($serviceStats);
    $totalOrders = array_sum($orderStats);
@endphp

<main class="main-content sd-page">
    <div class="sd-breadcrumb">
        <i class="bi bi-house-door"></i>
        <span>Overview</span>
        <i class="bi bi-chevron-right"></i>
        <strong>Dashboard</strong>
    </div>

    {{-- Welcome Banner --}}
    <section class="sd-banner">
        <div class="sd-banner-content">
            <span class="sd-eyebrow">BUSINESS OVERVIEW</span>
            <h1>Welcome back, {{ $admin->name }}.</h1>
            <p>Monitor your business performance, operations and customer activities from one place.</p>
            <div class="sd-banner-date">
                <i class="bi bi-calendar3"></i>
                {{ $now->format('l, d F Y') }}
            </div>
        </div>
        <i class="bi bi-speedometer2 sd-banner-icon"></i>
        <div class="sd-banner-brand">
            <img src="{{ $websiteSettings->logo_url }}" alt="{{ $websiteSettings->website_name }}">
        </div>
    </section>

    {{-- Business Performance --}}
    <div class="sd-section-header">
        <div>
            <h2>Business Performance</h2>
            <p>{{ $startDate->format('d M Y') }} - {{ $now->format('d M Y') }}</p>
        </div>
        <form method="get" action="{{ url('/superadminHomePage') }}">
            <select name="period" class="form-select sd-period-select" onchange="this.form.submit()" aria-label="Select reporting period">
                @foreach(['today' => 'Today', 'week' => 'This Week', 'month' => 'This Month', 'year' => 'This Year'] as $value => $label)
                    <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="sd-kpi-grid">
        <article class="sd-kpi-card">
            <div class="sd-kpi-header">
                <span>Completed Order Value</span>
                <div class="sd-kpi-icon sd-green"><i class="bi bi-wallet2"></i></div>
            </div>
            <h3 class="sd-money">RM {{ number_format($businessStats['sales'], 2) }}</h3>
            <div class="sd-kpi-footer">
                <span class="sd-kpi-period"><i class="bi bi-calendar-event"></i> {{ $periodLabel }}</span>
                <span>{{ $businessStats['completed_orders'] }} completed</span>
            </div>
        </article>

        <article class="sd-kpi-card">
            <div class="sd-kpi-header">
                <span>Total Orders</span>
                <div class="sd-kpi-icon sd-blue"><i class="bi bi-cart3"></i></div>
            </div>
            <h3>{{ number_format($businessStats['orders']) }}</h3>
            <div class="sd-kpi-footer">
                <span class="sd-kpi-period"><i class="bi bi-calendar-event"></i> {{ $periodLabel }}</span>
                <a href="{{ url('/superadmin/orderList') }}">View Orders <i class="bi bi-arrow-right"></i></a>
            </div>
        </article>

        <article class="sd-kpi-card">
            <div class="sd-kpi-header">
                <span>Registered Customers</span>
                <div class="sd-kpi-icon sd-purple"><i class="bi bi-people"></i></div>
            </div>
            <h3>{{ number_format($businessStats['customers']) }}</h3>
            <div class="sd-kpi-footer">
                <span>Current total</span>
                <span>Customer Accounts</span>
            </div>
        </article>

        <article class="sd-kpi-card">
            <div class="sd-kpi-header">
                <span>Active Products</span>
                <div class="sd-kpi-icon sd-orange"><i class="bi bi-box-seam"></i></div>
            </div>
            <h3>{{ number_format($businessStats['products']) }}</h3>
            <div class="sd-kpi-footer">
                <span>{{ $operationStats['categories'] }} categories</span>
                <a href="{{ url('/superadmin/productList') }}">View Products <i class="bi bi-arrow-right"></i></a>
            </div>
        </article>
    </div>

    {{-- Action Required --}}
    <section class="sd-action-section">
        <div class="sd-section-header">
            <div>
                <h2><i class="bi bi-bell"></i> Action Required</h2>
                <p>Current items that may require your attention.</p>
            </div>
        </div>

        <a
            href="{{ url('/superadmin/orderList?status=refund_pending') }}"
            class="sd-action-card mb-3"
            style="{{
                $pendingRefundOrderCount > 0
                    ? 'background: #fff7f7; border-color: #fecaca;'
                    : ''
            }}"
        >

            <div class="sd-action-icon sd-red">

                <i class="bi bi-arrow-counterclockwise"></i>

            </div>

            <div>

                <strong>
                    {{ number_format($pendingRefundOrderCount) }}
                </strong>

                <span>
                    Pending Refund Requests
                </span>

                @if($pendingRefundOrderCount > 0)

                    <small
                        class="d-block mt-1"
                        style="color: #b91c1c;"
                    >
                        Orders awaiting review
                    </small>

                @else

                    <small
                        class="d-block mt-1"
                        style="color: #64748b;"
                    >
                        No pending refund requests
                    </small>

                @endif

            </div>

            <i class="bi bi-chevron-right sd-action-arrow"></i>

        </a>

        <div class="sd-action-grid">
            @foreach([
                ['Pending Orders', $orderStats['pending'] + $orderStats['processing'], 'bi-cart-check', 'orange', '/superadmin/orderList?status=to_ship'],
                ['Pending Services', $serviceStats['pending'], 'bi-tools', 'blue', '/superadmin/serviceRequestList?status=pending'],
                ['Unread Messages', $messageStats['unread'], 'bi-envelope', 'purple', '/superadmin/customerMessages?status=unread'],
                ['Inventory Alerts', $operationStats['low_stock'] + $operationStats['out_of_stock'], 'bi-exclamation-triangle', 'red', '/superadmin/productList']
            ] as $action)
                <a href="{{ url($action[4]) }}" class="sd-action-card">
                    <div class="sd-action-icon sd-{{ $action[3] }}"><i class="bi {{ $action[2] }}"></i></div>
                    <div>
                        <strong>{{ $action[1] }}</strong>
                        <span>{{ $action[0] }}</span>
                    </div>
                    <i class="bi bi-chevron-right sd-action-arrow"></i>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Analytics --}}
    <div class="sd-analytics-grid">
        <section class="sd-card">
            <div class="sd-card-header">
                <div>
                    <h2>Business Analytics</h2>
                    <p>Order performance for {{ strtolower($periodLabel) }}.</p>
                </div>
                <div class="sd-chart-tabs">
                    <button type="button" class="sd-chart-tab active" data-chart="sales">Order Value</button>
                    <button type="button" class="sd-chart-tab" data-chart="orders">Orders</button>
                </div>
            </div>
            <div class="sd-card-body">
                <div class="sd-chart-summary">
                    <span id="chartSummaryLabel">Completed Order Value</span>
                    <h3 id="chartSummaryValue">RM {{ number_format($businessStats['sales'], 2) }}</h3>
                </div>
                <div class="sd-sales-chart">
                    <canvas id="salesChart" aria-label="Business performance chart"></canvas>
                </div>
                <p id="chartUnavailable" class="sd-muted" hidden>Chart unavailable. Please check your internet connection.</p>
            </div>
        </section>

        <section class="sd-card">
            <div class="sd-card-header">
                <div>
                    <h2>Order Overview</h2>
                    <p>Current status of all orders.</p>
                </div>
                <a href="{{ url('/superadmin/orderList') }}" class="sd-card-link"><i class="bi bi-arrow-up-right"></i></a>
            </div>
            <div class="sd-card-body">
                <div class="sd-doughnut-wrapper">
                    <canvas id="orderStatusChart" aria-label="Order status distribution"></canvas>
                    <div class="sd-doughnut-center">
                        <strong>{{ number_format($totalOrders) }}</strong>
                        <span>Total Orders</span>
                    </div>
                </div>
                <div class="sd-chart-legend">
                    @foreach([
                        ['pending', '#f59e0b'],
                        ['processing', '#2563eb'],
                        ['shipped', '#8b5cf6'],
                        ['delivered', '#06b6d4'],
                        ['completed', '#16a34a'],
                        ['cancelled', '#ef4444'],
                        ['refunded', '#64748b']
                    ] as $item)
                        <div class="sd-legend-item">
                            <span class="sd-legend-dot" style="background: {{ $item[1] }}"></span>
                            <span>{{ $orderLabels[$item[0]] }}</span>
                            <strong>{{ $orderStats[$item[0]] }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    {{-- Service and Customer Support --}}
    <div class="sd-two-grid">
        <section class="sd-card">
            <div class="sd-card-header">
                <div>
                    <h2>Service Management</h2>
                    <p>{{ $totalServices }} total service requests.</p>
                </div>
                <a href="{{ url('/superadmin/serviceRequestList') }}" class="sd-card-link">View All <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="sd-card-body">
                @foreach([
                    ['pending', '#f59e0b'],
                    ['confirmed', '#2563eb'],
                    ['in-progress', '#8b5cf6'],
                    ['completed', '#16a34a'],
                    ['cancelled', '#ef4444']
                ] as $item)
                    <div class="sd-progress-item">
                        <div class="sd-progress-label">
                            <span>{{ $serviceLabels[$item[0]] }}</span>
                            <strong>{{ $serviceStats[$item[0]] }}</strong>
                        </div>
                        <div class="sd-progress-track">
                            <div class="sd-progress-fill" style="background: {{ $item[1] }}; width: {{ $totalServices > 0 ? ($serviceStats[$item[0]] / $totalServices) * 100 : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="sd-card">
            <div class="sd-card-header">
                <div>
                    <h2>Customer Support</h2>
                    <p>Shared inbox for Staff and Superadmin.</p>
                </div>
                <a href="{{ url('/superadmin/customerMessages') }}" class="sd-card-link">Open Inbox <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="sd-card-body">
                <div class="sd-support-grid">
                    @foreach([
                        ['Total Messages', 'total', 'bi-inbox', 'dark'],
                        ['Unread', 'unread', 'bi-envelope', 'blue'],
                        ['In Review', 'read', 'bi-envelope-open', 'orange'],
                        ['Resolved', 'resolved', 'bi-check-circle', 'green']
                    ] as $item)
                        <div class="sd-support-card">
                            <div class="sd-support-icon sd-{{ $item[3] }}"><i class="bi {{ $item[2] }}"></i></div>
                            <strong>{{ $messageStats[$item[1]] }}</strong>
                            <span>{{ $item[0] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="sd-support-summary">
                    <span>Resolution Rate</span>
                    <strong>{{ $messageStats['total'] > 0 ? number_format(($messageStats['resolved'] / $messageStats['total']) * 100, 1) : 0 }}%</strong>
                </div>

                <div class="sd-progress-track">
                    <div class="sd-progress-fill" style="background: #16a34a; width: {{ $messageStats['total'] > 0 ? ($messageStats['resolved'] / $messageStats['total']) * 100 : 0 }}%"></div>
                </div>
            </div>
        </section>
    </div>

    {{-- Operations Overview --}}
    <div class="sd-section-header">
        <div>
            <h2>Operations Overview</h2>
            <p>Your current business resources.</p>
        </div>
    </div>

    <div class="sd-operations-grid">
        @foreach([
            ['Active Staff', 'staff', 'bi-person-badge', 'blue', '/superadmin/staffList'],
            ['Technicians', 'technicians', 'bi-tools', 'purple', '/superadmin/staffList'],
            ['Active Stores', 'stores', 'bi-shop', 'green', '/superadmin/storeList'],
            ['Categories', 'categories', 'bi-grid', 'orange', '/superadmin/categoryList']
        ] as $item)
            <a href="{{ url($item[4]) }}" class="sd-operation-card">
                <div class="sd-operation-icon sd-{{ $item[3] }}"><i class="bi {{ $item[2] }}"></i></div>
                <div>
                    <span>{{ $item[0] }}</span>
                    <strong>{{ $operationStats[$item[1]] }}</strong>
                </div>
                <i class="bi bi-arrow-up-right sd-operation-arrow"></i>
            </a>
        @endforeach
    </div>

    {{-- Recent Orders --}}
    <section class="sd-card">
        <div class="sd-card-header">
            <div>
                <h2>Recent Orders</h2>
                <p>Latest orders submitted by customers.</p>
            </div>
            <a href="{{ url('/superadmin/orderList') }}" class="sd-card-link">View All Orders <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="table-responsive">
            <table class="table sd-table align-middle">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Order Date</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentOrders as $order)
                        <tr>
                            <td><strong>#{{ $order->order_id }}</strong></td>
                            <td>
                                <div class="sd-table-person">
                                    <div class="sd-avatar">{{ mb_strtoupper(mb_substr($order->customer_name, 0, 1)) }}</div>
                                    <span>{{ $order->customer_name }}</span>
                                </div>
                            </td>
                            <td>
                                {{ $order->created_at?->copy()->setTimezone('Asia/Kuala_Lumpur')->format('d M Y') ?? '-' }}
                                <small>{{ $order->created_at?->copy()->setTimezone('Asia/Kuala_Lumpur')->format('h:i A') }}</small>
                            </td>
                            <td><strong>RM {{ number_format($order->total_price, 2) }}</strong></td>
                            <td>{{ strtoupper($order->payment_method ?? '-') }}</td>
                            <td>
                                @php

                                    $displayOrderStatus =
                                        $order->payment_status === 'refunded'
                                            ? 'refunded'
                                            : $order->status;

                                @endphp

                                <span class="sd-status sd-status-{{ $displayOrderStatus }}">

                                    <span></span>

                                    {{ $orderLabels[$displayOrderStatus]
                                        ?? ucfirst($displayOrderStatus) }}

                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="sd-empty">
                                    <i class="bi bi-cart3"></i>
                                    <h3>No orders yet</h3>
                                    <p>New customer orders will appear here.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Recent Service Requests --}}
    <section class="sd-card">
        <div class="sd-card-header">
            <div>
                <h2>Recent Service Requests</h2>
                <p>Latest repair and technical support bookings.</p>
            </div>
            <a href="{{ url('/superadmin/serviceRequestList') }}" class="sd-card-link">View All Requests <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="table-responsive">
            <table class="table sd-table align-middle">
                <thead>
                    <tr>
                        <th>Request ID</th>
                        <th>Customer</th>
                        <th>Service Type</th>
                        <th>Service Option</th>
                        <th>Technician</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentServices as $service)
                        <tr>
                            <td><strong>#{{ $service->request_id }}</strong></td>
                            <td>{{ $service->user->name ?? 'Unknown Customer' }}</td>
                            <td>
                                {{ $service->service_type }}
                                <small>{{ $service->device_type }} {{ $service->device_brand }}</small>
                            </td>
                            <td>
                                {{ ucwords(str_replace('-', ' ', $service->service_option)) }}
                                @if($service->service_location)
                                    <small>{{ $service->service_location }}</small>
                                @endif
                            </td>
                            <td>{{ $service->technician->name ?? 'Not assigned' }}</td>
                            <td>
                                <span class="sd-status sd-status-{{ $service->status }}">
                                    <span></span>{{ $serviceLabels[$service->status] ?? ucfirst($service->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="sd-empty">
                                    <i class="bi bi-tools"></i>
                                    <h3>No service requests yet</h3>
                                    <p>New service bookings will appear here.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Messages & Inventory --}}
    <div class="sd-two-grid">
        <section class="sd-card">
            <div class="sd-card-header">
                <div>
                    <h2>Recent Messages</h2>
                    <p>Latest customer enquiries.</p>
                </div>
                <a href="{{ url('/superadmin/customerMessages') }}" class="sd-card-link">View All <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="sd-card-body">
                @forelse($recentMessages as $message)
                    <a href="{{ url('/superadmin/customerMessages/'.$message->message_id) }}" class="sd-message-item">
                        <div class="sd-avatar {{ $message->status === 'unread' ? 'sd-unread-avatar' : '' }}">
                            {{ mb_strtoupper(mb_substr($message->name, 0, 1)) }}
                        </div>
                        <div class="sd-message-info">
                            <strong>{{ $message->name }}</strong>
                            <span>{{ $message->subject }}</span>
                            <p>{{ \Illuminate\Support\Str::limit($message->message, 65) }}</p>
                        </div>
                        <div class="sd-message-meta">
                            <span class="sd-status sd-status-{{ $message->status }}">{{ ucfirst($message->status) }}</span>
                            <small>{{ $message->created_at?->diffForHumans() }}</small>
                        </div>
                    </a>
                @empty
                    <div class="sd-empty">
                        <i class="bi bi-envelope"></i>
                        <h3>No messages yet</h3>
                        <p>Customer enquiries will appear here.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="sd-card">
            <div class="sd-card-header">
                <div>
                    <h2>Inventory Alerts</h2>
                    <p>Products at or below their minimum stock level.</p>
                </div>
                <a href="{{ url('/superadmin/productList') }}" class="sd-card-link">Manage Stock <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="sd-card-body">
                <div class="sd-inventory-summary">
                    <div class="sd-inventory-stat sd-orange">
                        <strong>{{ $operationStats['low_stock'] }}</strong>
                        <span>Low Stock</span>
                    </div>
                    <div class="sd-inventory-stat sd-red">
                        <strong>{{ $operationStats['out_of_stock'] }}</strong>
                        <span>Out of Stock</span>
                    </div>
                </div>

                @forelse($lowStockProducts as $product)
                    <div class="sd-stock-item">
                        <div class="sd-stock-icon"><i class="bi bi-box-seam"></i></div>
                        <div class="sd-stock-info">
                            <strong>{{ $product->name }}</strong>
                            <span>Product #{{ $product->getKey() }}</span>
                        </div>
                        <div class="sd-stock-count">
                            <strong class="{{ $product->stock_quantity <= 0 ? 'sd-text-red' : 'sd-text-orange' }}">{{ $product->stock_quantity }}</strong>
                            <span>{{ $product->stock_quantity <= 0 ? 'Out of Stock' : 'Remaining' }}</span>
                        </div>
                    </div>
                @empty
                    <div class="sd-empty">
                        <i class="bi bi-check-circle"></i>
                        <h3>Stock levels are healthy</h3>
                        <p>No active products currently require stock replenishment.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    <div class="sd-dashboard-footer">
        <span><i class="bi bi-clock-history"></i> Data loaded at {{ $now->format('d M Y, h:i A') }} MYT</span>
        <a href="{{ url('/superadminHomePage').'?period='.$period }}"><i class="bi bi-arrow-clockwise"></i> Refresh Dashboard</a>
    </div>
</main>

<script>
    (function() {
        if(typeof Chart === 'undefined') {
            document.getElementById('chartUnavailable').hidden = false;
            return;
        }

        const chartLabels = @json($chartLabels);
        const salesData = @json($chartSales);
        const orderData = @json($chartOrders);
        const statusData = @json(array_values($orderStats));

        const currencyFormatter = new Intl.NumberFormat('en-MY', {
            style: 'currency',
            currency: 'MYR'
        });

        let currentChart = 'sales';

        const salesCanvas = document.getElementById('salesChart');
        const salesContext = salesCanvas.getContext('2d');

        const gradient = salesContext.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(37,99,235,0.20)');
        gradient.addColorStop(1, 'rgba(37,99,235,0.00)');

        const salesChart = new Chart(salesCanvas, {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Completed Order Value',
                    data: salesData,
                    borderColor: '#2563eb',
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.3,
                    borderWidth: 2.5,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#2563eb'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return currentChart === 'sales'
                                    ? currencyFormatter.format(context.parsed.y)
                                    : context.parsed.y + ' orders';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#94a3b8',
                            maxTicksLimit: 8,
                            font: {
                                size: 11
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#eef0f2'
                        },
                        ticks: {
                            color: '#94a3b8',
                            font: {
                                size: 11
                            },
                            callback: function(value) {
                                return currentChart === 'sales'
                                    ? 'RM ' + Number(value).toLocaleString('en-MY')
                                    : value;
                            }
                        }
                    }
                }
            }
        });

        document.querySelectorAll('.sd-chart-tab').forEach(button => {
            button.addEventListener('click', function() {
                document.querySelectorAll('.sd-chart-tab').forEach(tab => tab.classList.remove('active'));
                this.classList.add('active');

                currentChart = this.dataset.chart;

                if(currentChart === 'sales') {
                    salesChart.data.datasets[0].data = salesData;
                    salesChart.data.datasets[0].label = 'Completed Order Value';
                    salesChart.data.datasets[0].borderColor = '#2563eb';
                    salesChart.data.datasets[0].backgroundColor = gradient;
                    salesChart.data.datasets[0].pointBackgroundColor = '#2563eb';

                    delete salesChart.options.scales.y.ticks.precision;

                    document.getElementById('chartSummaryLabel').textContent = 'Completed Order Value';
                    document.getElementById('chartSummaryValue').textContent = currencyFormatter.format(salesData.reduce((total, value) => total + value, 0));
                } else {
                    salesChart.data.datasets[0].data = orderData;
                    salesChart.data.datasets[0].label = 'Total Orders';
                    salesChart.data.datasets[0].borderColor = '#8b5cf6';
                    salesChart.data.datasets[0].backgroundColor = 'rgba(139,92,246,0.08)';
                    salesChart.data.datasets[0].pointBackgroundColor = '#8b5cf6';

                    salesChart.options.scales.y.ticks.precision = 0;

                    document.getElementById('chartSummaryLabel').textContent = 'Total Orders';
                    document.getElementById('chartSummaryValue').textContent = orderData.reduce((total, value) => total + value, 0).toLocaleString();
                }

                salesChart.update();
            });
        });

        const hasOrders = statusData.some(value => value > 0);

        new Chart(document.getElementById('orderStatusChart'), {
            type: 'doughnut',
            data: {
                labels: hasOrders
                    ? @json(array_values($orderLabels))
                    : ['No Orders'],
                datasets: [{
                    data: hasOrders ? statusData : [1],
                    backgroundColor: hasOrders
                        ? [
                            '#f59e0b',
                            '#2563eb',
                            '#8b5cf6',
                            '#06b6d4',
                            '#16a34a',
                            '#ef4444',
                            '#64748b'
                        ]
                        : ['#e5e7eb'],
                    borderWidth: 0,
                    hoverOffset: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '76%',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        enabled: hasOrders
                    }
                }
            }
        });
    })();
</script>
</body>
</html>