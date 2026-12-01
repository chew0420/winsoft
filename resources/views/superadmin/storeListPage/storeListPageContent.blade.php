<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store Management | {{ $websiteSettings->website_name }}</title>
</head>
<body>
<div class="d-flex">
    <main class="main-content pl-page sm-page">
        @foreach(['success', 'error'] as $messageType)
            @if(session()->has($messageType))
                <div class="alert alert-{{ $messageType === 'success' ? 'success' : 'danger' }} alert-dismissible fade show">
                    {{ session()->get($messageType) }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
        @endforeach

        <div class="pl-breadcrumb">
            <a href="{{ url('/superadminHomePage') }}">Dashboard</a>
            <i class="bi bi-chevron-right"></i>
            <span>Website Management</span>
            <i class="bi bi-chevron-right"></i>
            <span>Store Management</span>
        </div>

        <section class="pl-banner">
            <div class="pl-banner-content">
                <span>WEBSITE MANAGEMENT</span>
                <h1>Store Management</h1>
                <p>Manage your store locations, business hours and service availability.</p>
            </div>
            <div class="pl-banner-icon"><i class="bi bi-shop"></i></div>
        </section>

        <div class="pl-stats-grid">
            <div class="pl-stat-card">
                <div class="pl-stat-icon pl-icon-dark"><i class="bi bi-shop"></i></div>
                <div>
                    <span>Total Stores</span>
                    <h3>{{ $stats['total'] }}</h3>
                </div>
            </div>
            <div class="pl-stat-card">
                <div class="pl-stat-icon sm-icon-green"><i class="bi bi-check-circle"></i></div>
                <div>
                    <span>Active Stores</span>
                    <h3>{{ $stats['active'] }}</h3>
                </div>
            </div>
            <div class="pl-stat-card">
                <div class="pl-stat-icon pl-icon-blue"><i class="bi bi-tools"></i></div>
                <div>
                    <span>Service Locations</span>
                    <h3>{{ $stats['bookable'] }}</h3>
                </div>
            </div>
        </div>

        <section class="pl-workspace">
            <div class="pl-workspace-header">
                <div>
                    <h2>Manage Stores</h2>
                    <p>Add or update the stores displayed on your website.</p>
                </div>
                <a href="{{ url('/superadmin/storeList/add') }}" class="sm-add-btn"><i class="bi bi-plus-lg"></i> Add Store</a>
            </div>

            <div class="sm-filter-bar">
                <div class="pl-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="storeSearch" placeholder="Search stores..." aria-label="Search stores">
                </div>
                <select id="storeStatusFilter" class="form-select" aria-label="Filter store status">
                    <option value="all">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <select id="storeTypeFilter" class="form-select" aria-label="Filter store type">
                    <option value="all">All Store Types</option>
                    <option value="headquarters">Headquarters</option>
                    <option value="branch">Branch</option>
                </select>
            </div>

            <div class="pl-result-bar">
                Showing <strong id="visibleStores">{{ $stores->count() }}</strong> of {{ $stores->count() }} stores
            </div>

            <div class="sm-store-grid">
                @forelse($stores as $store)
                    <article class="sm-store-card" data-status="{{ $store->status }}" data-type="{{ $store->store_type }}">
                        <div class="sm-store-image">
                            @if($store->image_url)
                                <img src="{{ $store->image_url }}" alt="{{ $store->store_name }}">
                            @else
                                <i class="bi bi-shop sm-image-fallback"></i>
                            @endif

                            <span class="sm-store-type">{{ $store->type_label }}</span>
                            <span class="sm-status sm-status-{{ $store->status }}">{{ ucfirst($store->status) }}</span>
                        </div>

                        <div class="sm-store-body">
                            <div class="sm-store-heading">
                                <small>STORE #{{ $store->store_id }}</small>
                                <h3>{{ $store->store_name }}</h3>
                                <span><i class="bi bi-geo-alt"></i> {{ $store->city }}, {{ $store->state }}</span>
                            </div>

                            <div class="sm-store-details">
                                <div>
                                    <i class="bi bi-map"></i>
                                    <span>{{ $store->address }}</span>
                                </div>
                                <div>
                                    <i class="bi bi-telephone"></i>
                                    <span>{{ $store->phone_number ?? 'Not provided' }}</span>
                                </div>
                                <div>
                                    <i class="bi bi-clock"></i>
                                    <div>
                                        <strong>{{ $store->operating_days_label }}</strong>
                                        <span>{{ $store->business_hours }}</span>
                                    </div>
                                </div>
                                <div>
                                    <i class="bi bi-tools"></i>
                                    <span>{{ $store->accept_service_booking ? 'Accepts Service Booking' : 'Service Booking Disabled' }}</span>
                                </div>
                            </div>

                            <div class="sm-store-meta">
                                <span><i class="bi bi-clipboard-check"></i> {{ $store->service_requests_count }} Service Requests</span>
                                <span>Order: {{ $store->display_order }}</span>
                            </div>
                        </div>

                        <div class="sm-store-footer">
                            <a href="{{ url('/superadmin/storeList/edit/'.$store->store_id) }}" class="sm-edit-btn"><i class="bi bi-pencil-square"></i> Edit Store</a>

                            <form method="post" action="{{ url('/superadmin/storeList/status/'.$store->store_id) }}" onsubmit="return confirm('Change the status of this store?');">
                                @csrf
                                <input type="hidden" name="status" value="{{ $store->status === 'active' ? 'inactive' : 'active' }}">
                                <button type="submit" class="sm-toggle-btn {{ $store->status === 'active' ? 'sm-deactivate' : 'sm-activate' }}">
                                    {{ $store->status === 'active' ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="pl-empty">
                        <i class="bi bi-shop"></i>
                        <h3>No stores found</h3>
                        <p>Add your first store to display it on your website.</p>
                        <a href="{{ url('/superadmin/storeList/add') }}" class="sm-add-btn">Add Store</a>
                    </div>
                @endforelse
            </div>

            <div id="noMatchingStores" class="pl-empty" hidden>
                <i class="bi bi-search"></i>
                <h3>No matching stores</h3>
                <p>Try another keyword or change the filters.</p>
            </div>
        </section>

        <div class="ws-global-notice mt-4">
            <div class="ws-notice-icon"><i class="bi bi-info-circle"></i></div>
            <div>
                <h4>Store Availability</h4>
                <p>Inactive stores are hidden from connected public pages and new service bookings. Existing service records are preserved.</p>
            </div>
        </div>
    </main>
</div>

<script>
    const storeSearch = document.getElementById('storeSearch');
    const storeStatusFilter = document.getElementById('storeStatusFilter');
    const storeTypeFilter = document.getElementById('storeTypeFilter');
    const storeCards = document.querySelectorAll('.sm-store-card');

    function filterStores() {
        const keyword = storeSearch.value.toLowerCase().trim();
        const status = storeStatusFilter.value;
        const type = storeTypeFilter.value;
        let visibleCount = 0;

        storeCards.forEach(card => {
            const matchSearch = card.textContent.toLowerCase().includes(keyword);
            const matchStatus = status === 'all' || card.dataset.status === status;
            const matchType = type === 'all' || card.dataset.type === type;
            const visible = matchSearch && matchStatus && matchType;

            card.hidden = !visible;

            if(visible) visibleCount++;
        });

        document.getElementById('visibleStores').textContent = visibleCount;
        document.getElementById('noMatchingStores').hidden = storeCards.length === 0 || visibleCount > 0;
    }

    storeSearch.addEventListener('input', filterStores);
    storeStatusFilter.addEventListener('change', filterStores);
    storeTypeFilter.addEventListener('change', filterStores);
</script>
</body>
</html>