@if($activeTheme === 'corporate')
    @include('themes.corporate.navBar', ['isCustomer' => true])
@elseif($activeTheme === 'minimalist')
    @include('themes.minimalist.navBar', ['isCustomer' => true])
@else

@php
    $navigationItems = [
        ['label' => 'Home', 'icon' => 'fa-house', 'url' => '/customerHomePage', 'patterns' => ['customerHomePage']],
        ['label' => 'Shopping', 'icon' => 'fa-shopping-bag', 'url' => '/customer/shop', 'patterns' => ['customer/shop*', 'customer/product/*']],
        ['label' => 'Service', 'icon' => 'fa-screwdriver-wrench', 'url' => '/customer/service', 'patterns' => ['customer/service', 'customer/service/*']],
        ['label' => 'Contact Us', 'icon' => 'fa-envelope', 'url' => '/customer/contactUs', 'patterns' => ['customer/contactUs*']],
        ['label' => 'Store Location', 'icon' => 'fa-location-dot', 'url' => '/customer/storeLocation', 'patterns' => ['customer/storeLocation*']]
    ];

    $cartActive = request()->is('customer/cart*', 'customer/checkout*');
    $profileActive = request()->is('customer/profile*', 'customer/order*', 'customer/serviceRequests*');
@endphp

<header class="vn-header">
    <div class="vn-topbar">
        <div class="vn-container vn-topbar-inner">

            {{-- Website Branding --}}
            <a href="{{ url('/customerHomePage') }}" class="vn-brand">
                <div class="vn-brand-logo">
                    <img src="{{ $websiteSettings->logo_url }}" alt="{{ $websiteSettings->website_name }}">
                </div>
                <div class="vn-brand-text">
                    <strong>{{ $websiteSettings->website_name }}</strong>
                    <span>Your Trusted IT Partner</span>
                </div>
            </a>

            {{-- Customer Account Actions --}}
            <div class="vn-account-actions">
                <a href="{{ url('/customer/cart') }}" class="vn-login-btn {{ $cartActive ? 'vn-account-active' : '' }}" title="Shopping Cart" aria-label="Shopping Cart">
                    <i class="fas fa-cart-shopping"></i>
                    <span>Cart</span>
                </a>

                <a href="{{ url('/customer/profile') }}" class="vn-login-btn {{ $profileActive ? 'vn-account-active' : '' }}" title="My Profile" aria-label="My Profile">
                    <i class="fas fa-user"></i>
                    <span>Profile</span>
                </a>

                <form id="customerLogoutForm" action="{{ route('logout') }}" method="POST" hidden>
                    @csrf
                </form>
                <button type="submit" form="customerLogoutForm" class="vn-register-btn" title="Logout" aria-label="Logout">
                    <i class="fas fa-right-from-bracket"></i>
                    <span>Logout</span>
                </button>

                <button type="button" class="vn-menu-toggle" id="customerMenuToggle" aria-label="Open navigation" aria-controls="customerNavigation" aria-expanded="false">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Main Navigation --}}
    <nav class="vn-navigation" id="customerNavigation" aria-label="Main navigation">
        <div class="vn-container vn-nav-inner">
            @foreach($navigationItems as $item)
                @php
                    $isActive = request()->is(...$item['patterns']);
                @endphp

                <a href="{{ url($item['url']) }}" class="vn-nav-link {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>
                    <i class="fas {{ $item['icon'] }}"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>
</header>

<script>
    (function() {
        const menuToggle = document.getElementById('customerMenuToggle');
        const navigation = document.getElementById('customerNavigation');
        const menuIcon = menuToggle.querySelector('i');

        function setMenuState(isOpen, restoreFocus = false) {
            navigation.classList.toggle('vn-open', isOpen);
            menuToggle.setAttribute('aria-expanded', String(isOpen));
            menuToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
            menuIcon.className = isOpen ? 'fas fa-xmark' : 'fas fa-bars';

            if(restoreFocus) {
                menuToggle.focus();
            }
        }

        menuToggle.addEventListener('click', function() {
            setMenuState(!navigation.classList.contains('vn-open'));
        });

        navigation.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', function() {
                setMenuState(false);
            });
        });

        document.addEventListener('click', function(event) {
            if(!event.target.closest('.vn-header')) {
                setMenuState(false);
            }
        });

        document.addEventListener('keydown', function(event) {
            if(event.key === 'Escape' && navigation.classList.contains('vn-open')) {
                setMenuState(false, true);
            }
        });

        window.addEventListener('resize', function() {
            if(window.innerWidth > 768) {
                setMenuState(false);
            }
        });
    })();
</script>
@endif