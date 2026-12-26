<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Store Locations | Winsoft Solutions</title>
    <link href="{{ $versionedAsset('css/customer.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<div class="sl-page {{ $activeTheme === 'corporate' ? 'cp-store-page' : ($activeTheme === 'minimalist' ? 'ml-store-page' : '') }}">
    <div class="sl-container">
        <div class="sl-breadcrumb">
            <a href="{{ url('/customerHomePage') }}">Home</a>
            <i class="fas fa-chevron-right"></i>
            <span>Store Locations</span>
        </div>

        <section class="sl-hero">
            <div class="sl-hero-content">
                @if($activeTheme === 'minimalist')
                    <span class="sl-eyebrow">EXPERIENCE IN PERSON</span>
                    <h1>Come and find us.</h1>
                    <p>Discover our spaces, meet our team and experience technology in person.</p>
                @else
                    <span class="sl-eyebrow">Visit Our Stores</span>
                    <h1>Find a Winsoft Store Near You</h1>
                    <p>Visit our stores for computer products, professional repairs and technical support. Our team is ready to assist you.</p>
                @endif
                <div class="sl-hero-meta">
                    <i class="fas fa-location-dot"></i>
                    <span>{{ $stores->count() }} Store Locations</span>
                </div>
            </div>
            <div class="sl-hero-icon"><i class="fas fa-map-location-dot"></i></div>
        </section>

        <div class="sl-section-header">
            <div>
                <span class="sl-eyebrow">Our Locations</span>
                <h2>Visit Your Nearest Store</h2>
                <p>Choose a convenient location and let our team assist you.</p>
            </div>
            <span class="sl-location-count">{{ count($stores) }} Locations</span>
        </div>

        <div class="sl-stores-grid">
            @forelse($stores as $store)
                <article class="sl-store-card">
                    <div class="sl-image-wrapper">
                        @if($store->image_url)
                            <img src="{{ $store->image_url }}" alt="{{ $store->store_name }}" class="sl-store-image">
                        @endif

                        <div class="sl-image-fallback"><i class="fas fa-store"></i></div>
                        <span class="sl-store-label">{{ $store->type_label }}</span>

                        <span class="sl-store-status" data-opening="{{ $store->opening_time }}" data-closing="{{ $store->closing_time }}" data-days="{{ implode(',', $store->operating_days ?? []) }}">
                            <span class="sl-status-dot"></span>
                            <span class="sl-status-text">Checking hours...</span>
                        </span>
                    </div>

                    <div class="sl-store-body">
                        @if($activeTheme === 'minimalist')
                            <span class="ml-store-index">LOCATION / {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        @endif
                        
                        <div class="sl-store-heading">
                            <h3>{{ $store->store_name }}</h3>
                            <span><i class="fas fa-location-dot"></i> {{ $store->city }}, {{ $store->state }}</span>
                        </div>

                        <div class="sl-store-details">
                            <div class="sl-detail-item">
                                <div class="sl-detail-icon"><i class="fas fa-map-marker-alt"></i></div>
                                <div class="sl-detail-content">
                                    <span>Store Address</span>
                                    <p>{{ $store->address }}</p>
                                </div>
                            </div>

                            @if($store->phone_number)
                                <div class="sl-detail-item">
                                    <div class="sl-detail-icon"><i class="fas fa-phone"></i></div>
                                    <div class="sl-detail-content">
                                        <span>Contact Number</span>
                                        <a href="{{ $store->phone_link }}">{{ $store->phone_number }}</a>
                                    </div>
                                </div>
                            @endif

                            @if($store->email)
                                <div class="sl-detail-item">
                                    <div class="sl-detail-icon"><i class="fas fa-envelope"></i></div>
                                    <div class="sl-detail-content">
                                        <span>Email Address</span>
                                        <a href="mailto:{{ $store->email }}">{{ $store->email }}</a>
                                    </div>
                                </div>
                            @endif

                            <div class="sl-detail-item">
                                <div class="sl-detail-icon"><i class="fas fa-clock"></i></div>
                                <div class="sl-detail-content">
                                    <span>Business Hours</span>
                                    <div class="sl-business-hours">
                                        <div class="sl-hours-row">
                                            <span>{{ $store->operating_days_label }}</span>
                                            <strong>{{ $store->business_hours }}</strong>
                                        </div>
                                        <div class="sl-hours-row">
                                            <span>Other Days</span>
                                            <strong class="sl-closed-text">{{ count($store->operating_days ?? []) === 7 ? 'Open Daily' : 'Closed' }}</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @if($store->accept_service_booking)
                                <div class="sl-service-available">
                                    <i class="fas fa-circle-check"></i> Repair Service Available
                                </div>
                            @endif
                        </div>

                        <div class="sl-store-actions">
                            <a href="{{ $store->directions_url }}" target="_blank" rel="noopener noreferrer" class="sl-direction-btn"><i class="fas fa-location-arrow"></i> Get Directions</a>

                            @if($store->phone_number)
                                <a href="{{ $store->phone_link }}" class="sl-call-btn"><i class="fas fa-phone"></i> Call Store</a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="sl-empty-state">
                    <i class="fas fa-store"></i>
                    <h3>No store locations available</h3>
                    <p>Please check back later or contact our customer support team.</p>
                    <a href="{{ url('/customer/contactUs') }}" class="sl-book-btn">Contact Us</a>
                </div>
            @endforelse
        </div>

        <section class="sl-support-banner">
            <div class="sl-support-icon"><i class="fas fa-screwdriver-wrench"></i></div>
            <div class="sl-support-content">
                <span class="sl-eyebrow">Repair & Technical Support</span>
                <h3>Need Professional Repair Services?</h3>
                <p>Book a repair appointment online and choose your preferred service location before visiting our store.</p>
            </div>
            <a href="{{ url('/customer/service') }}" class="sl-book-btn">Book a Service <i class="fas fa-arrow-right"></i></a>
        </section>

        <div class="sl-bottom-note">
            <i class="fas fa-circle-info"></i>
            <p>Store operating hours may vary during public holidays. We recommend contacting the store before your visit.</p>
        </div>
    </div>
</div>

<script>
    function updateStoreStatus() {
        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Kuala_Lumpur',
            weekday: 'short',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23'
        }).formatToParts(new Date());

        const current = {};
        parts.forEach(part => current[part.type] = part.value);

        const weekdays = {
            Mon: 1,
            Tue: 2,
            Wed: 3,
            Thu: 4,
            Fri: 5,
            Sat: 6,
            Sun: 7
        };

        const currentDay = weekdays[current.weekday];
        const currentMinutes = Number(current.hour) * 60 + Number(current.minute);

        function toMinutes(time) {
            const [hours, minutes] = time.split(':').map(Number);
            return hours * 60 + minutes;
        }

        document.querySelectorAll('.sl-store-status').forEach(store => {
            const operatingDays = store.dataset.days.split(',').map(Number);
            const opening = toMinutes(store.dataset.opening);
            const closing = toMinutes(store.dataset.closing);

            const isOpen = operatingDays.includes(currentDay) && currentMinutes >= opening && currentMinutes < closing;

            store.classList.toggle('sl-status-open', isOpen);
            store.classList.toggle('sl-status-closed', !isOpen);
            store.querySelector('.sl-status-text').textContent = isOpen ? 'Open Now' : 'Closed';
        });
    }

    document.querySelectorAll('.sl-store-image').forEach(image => {
        function showFallback() {
            image.style.display = 'none';
        }

        image.addEventListener('error', showFallback);
        if(image.complete && image.naturalWidth === 0) showFallback();
    });

    updateStoreStatus();
    setInterval(updateStoreStatus, 60000);
</script>