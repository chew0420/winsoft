@php
    $homeUrl = $isCustomer ? '/customerHomePage' : '/';
    $shopUrl = $isCustomer ? '/customer/shop' : '/shop';
    $serviceUrl = $isCustomer ? '/customer/service' : '/login';
    $contactUrl = $isCustomer ? '/customer/contactUs' : '/contactUs';
    $storeUrl = $isCustomer ? '/customer/storeLocation' : '/storeLocation';

    $navigationItems = [
        ['label' => 'Home', 'url' => $homeUrl, 'patterns' => $isCustomer ? ['customerHomePage'] : ['/', 'mainPage']],
        ['label' => 'Products', 'url' => $shopUrl, 'patterns' => $isCustomer ? ['customer/shop*', 'customer/product/*'] : ['shop*', 'product/*']],
        ['label' => 'Services', 'url' => $serviceUrl, 'patterns' => $isCustomer ? ['customer/service', 'customer/service/*'] : []],
        ['label' => 'Contact', 'url' => $contactUrl, 'patterns' => $isCustomer ? ['customer/contactUs*'] : ['contactUs*']],
        ['label' => 'Our Stores', 'url' => $storeUrl, 'patterns' => $isCustomer ? ['customer/storeLocation*'] : ['storeLocation*']]
    ];
@endphp

<header class="cp-header">
    <div class="cp-topbar">
        <div class="cp-container cp-topbar-inner">
            <div class="cp-topbar-contact">
                @if($websiteSettings->contact_phone)
                    <a href="{{ $websiteSettings->phone_link }}"><i class="fas fa-phone"></i> {{ $websiteSettings->contact_phone }}</a>
                @endif

                @if($websiteSettings->contact_email)
                    <a href="mailto:{{ $websiteSettings->contact_email }}"><i class="fas fa-envelope"></i> {{ $websiteSettings->contact_email }}</a>
                @endif
            </div>

            <span>Professional IT Solutions</span>
        </div>
    </div>

    <div class="cp-header-main">
        <div class="cp-container cp-header-inner">
            <a href="{{ url($homeUrl) }}" class="cp-brand">
                <img src="{{ $websiteSettings->logo_url }}" alt="{{ $websiteSettings->website_name }}">
                <div>
                    <strong>{{ $websiteSettings->website_name }}</strong>
                    <span>TECHNOLOGY & SOLUTIONS</span>
                </div>
            </a>

            <nav class="cp-navigation" id="cpNavigation" aria-label="Main navigation">
                @foreach($navigationItems as $item)
                    @php
                        $isActive = !empty($item['patterns']) && request()->is(...$item['patterns']);
                    @endphp

                    <a href="{{ url($item['url']) }}" class="cp-nav-link {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="cp-account-actions">
                @if($isCustomer)
                    <a href="{{ url('/customer/cart') }}" class="cp-icon-btn {{ request()->is('customer/cart*', 'customer/checkout*') ? 'active' : '' }}" title="Shopping Cart" aria-label="Shopping Cart"><i class="fas fa-cart-shopping"></i></a>
                    <a href="{{ url('/customer/profile') }}" class="cp-icon-btn {{ request()->is('customer/profile*', 'customer/order*', 'customer/serviceRequests*') ? 'active' : '' }}" title="My Profile" aria-label="My Profile"><i class="fas fa-user"></i></a>
                    <form id="corporateLogoutForm" action="{{ route('logout') }}" method="POST" hidden>
                        @csrf
                    </form>
                    <button type="submit" form="corporateLogoutForm" class="cp-header-btn" aria-label="Logout"><i class="fas fa-right-from-bracket"></i><span>Logout</span></button>
                @else
                    <a href="{{ url('/login') }}" class="cp-icon-btn" title="Login" aria-label="Login"><i class="fas fa-user"></i></a>
                    <a href="{{ url('/register') }}" class="cp-header-btn"><span>Register</span><i class="fas fa-arrow-right"></i></a>
                @endif

                <button type="button" class="cp-menu-toggle" id="cpMenuToggle" aria-controls="cpNavigation" aria-expanded="false" aria-label="Open navigation"><i class="fas fa-bars"></i></button>
            </div>
        </div>
    </div>
</header>

<script>
    (function() {
        const toggle = document.getElementById('cpMenuToggle');
        const navigation = document.getElementById('cpNavigation');

        function setMenu(open) {
            navigation.classList.toggle('cp-open', open);
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
            toggle.querySelector('i').className = open ? 'fas fa-xmark' : 'fas fa-bars';
        }

        toggle.addEventListener('click', () => setMenu(!navigation.classList.contains('cp-open')));

        navigation.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => setMenu(false));
        });

        document.addEventListener('click', event => {
            if(!event.target.closest('.cp-header')) {
                setMenu(false);
            }
        });

        document.addEventListener('keydown', event => {
            if(event.key === 'Escape' && navigation.classList.contains('cp-open')) {
                setMenu(false);
                toggle.focus();
            }
        });

        window.addEventListener('resize', () => {
            if(window.innerWidth > 1100) {
                setMenu(false);
            }
        });
    })();
</script>