@php
    $homeUrl = $isCustomer ? '/customerHomePage' : '/';
    $shopUrl = $isCustomer ? '/customer/shop' : '/shop';
    $serviceUrl = $isCustomer ? '/customer/service' : '/login';
    $storeUrl = $isCustomer ? '/customer/storeLocation' : '/storeLocation';
    $contactUrl = $isCustomer ? '/customer/contactUs' : '/contactUs';

    $navigationItems = [
        ['label' => 'Discover', 'url' => $homeUrl, 'patterns' => $isCustomer ? ['customerHomePage'] : ['/', 'mainPage']],
        ['label' => 'Collection', 'url' => $shopUrl, 'patterns' => $isCustomer ? ['customer/shop*', 'customer/product/*'] : ['shop*', 'product/*']],
        ['label' => 'Services', 'url' => $serviceUrl, 'patterns' => $isCustomer ? ['customer/service', 'customer/service/*'] : []],
        ['label' => 'Our Stores', 'url' => $storeUrl, 'patterns' => $isCustomer ? ['customer/storeLocation*'] : ['storeLocation*']],
        ['label' => 'Contact', 'url' => $contactUrl, 'patterns' => $isCustomer ? ['customer/contactUs*'] : ['contactUs*']]
    ];
@endphp

<header class="ml-header">
    <div class="ml-announcement">Technology, thoughtfully selected.</div>

    <div class="ml-header-main ml-container">
        <div class="ml-header-left">
            <button type="button" class="ml-icon-btn" id="mlMenuToggle" aria-label="Toggle navigation" aria-controls="mlNavigation" aria-expanded="false"><i class="fas fa-bars"></i></button>
            <button type="button" class="ml-icon-btn" id="mlSearchToggle" aria-label="Search products" aria-controls="mlSearchPanel" aria-expanded="false"><i class="fas fa-magnifying-glass"></i></button>
        </div>

        <a href="{{ url($homeUrl) }}" class="ml-brand">
            <img src="{{ $websiteSettings->logo_url }}" alt="{{ $websiteSettings->website_name }}">
            <strong>{{ $websiteSettings->website_name }}</strong>
            <span>TECHNOLOGY WITH INTENTION</span>
        </a>

        <div class="ml-header-right">
            @if($isCustomer)
                <a href="{{ url('/customer/profile') }}" class="ml-icon-btn {{ request()->is('customer/profile*', 'customer/order*', 'customer/serviceRequests*') ? 'active' : '' }}" title="My Account" aria-label="My Account"><i class="far fa-user"></i></a>
                <a href="{{ url('/customer/cart') }}" class="ml-icon-btn {{ request()->is('customer/cart*', 'customer/checkout*') ? 'active' : '' }}" title="Shopping Bag" aria-label="Shopping Bag"><i class="fas fa-bag-shopping"></i></a>
                <form id="minimalistLogoutForm" action="{{ route('logout') }}" method="POST" hidden>
                    @csrf
                </form>
                <button type="submit" form="minimalistLogoutForm" class="ml-icon-btn" title="Logout" aria-label="Logout"><i class="fas fa-right-from-bracket"></i></button>
            @else
                <a href="{{ url('/login') }}" class="ml-icon-btn" title="Login" aria-label="Login"><i class="far fa-user"></i></a>
                <a href="{{ url('/register') }}" class="ml-register-link">Register</a>
            @endif
        </div>
    </div>

    <nav class="ml-navigation" id="mlNavigation" aria-label="Main navigation">
        @foreach($navigationItems as $item)
            @php
                $isActive = !empty($item['patterns']) && request()->is(...$item['patterns']);
            @endphp

            <a href="{{ url($item['url']) }}" class="ml-nav-link {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>{{ $item['label'] }}</a>
        @endforeach
    </nav>

    <div class="ml-search-panel" id="mlSearchPanel" hidden>
        <form method="get" action="{{ url($shopUrl) }}" class="ml-search-form">
            <i class="fas fa-magnifying-glass"></i>
            <input type="search" name="search" id="mlSearchInput" placeholder="Discover something new..." maxlength="200" aria-label="Search products" required>
            <button type="submit">Search <i class="fas fa-arrow-right"></i></button>
        </form>
    </div>
</header>

<script>
    (function() {
        const menuToggle = document.getElementById('mlMenuToggle');
        const navigation = document.getElementById('mlNavigation');
        const searchToggle = document.getElementById('mlSearchToggle');
        const searchPanel = document.getElementById('mlSearchPanel');
        const searchInput = document.getElementById('mlSearchInput');

        function setMenu(open) {
            navigation.classList.toggle('ml-open', open);
            menuToggle.setAttribute('aria-expanded', String(open));
            menuToggle.querySelector('i').className = open ? 'fas fa-xmark' : 'fas fa-bars';
        }

        function setSearch(open) {
            searchPanel.hidden = !open;
            searchToggle.setAttribute('aria-expanded', String(open));

            if(open) {
                searchInput.focus();
            }
        }

        menuToggle.addEventListener('click', () => {
            setSearch(false);
            setMenu(!navigation.classList.contains('ml-open'));
        });

        searchToggle.addEventListener('click', () => {
            setMenu(false);
            setSearch(searchPanel.hidden);
        });

        document.addEventListener('click', event => {
            if(!event.target.closest('.ml-header')) {
                setMenu(false);
                setSearch(false);
            }
        });

        document.addEventListener('keydown', event => {
            if(event.key === 'Escape') {
                if(!searchPanel.hidden) {
                    setSearch(false);
                    searchToggle.focus();
                } else if(navigation.classList.contains('ml-open')) {
                    setMenu(false);
                    menuToggle.focus();
                }
            }
        });

        window.addEventListener('resize', () => {
            if(window.innerWidth > 768) {
                setMenu(false);
            }
        });
    })();
</script>