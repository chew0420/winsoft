@if($activeTheme === 'corporate')
    @include('themes.corporate.navBar', ['isCustomer' => false])
@elseif($activeTheme === 'minimalist')
    @include('themes.minimalist.navBar', ['isCustomer' => false])
@else

@php
    $navigationItems = [
        ['label' => 'Home', 'icon' => 'fa-house', 'url' => '/', 'patterns' => ['/', 'mainPage']],
        ['label' => 'Shopping', 'icon' => 'fa-shopping-bag', 'url' => '/shop', 'patterns' => ['shop*', 'product/*']],
        ['label' => 'Service', 'icon' => 'fa-screwdriver-wrench', 'url' => '/login', 'patterns' => []],
        ['label' => 'Contact Us', 'icon' => 'fa-envelope', 'url' => '/contactUs', 'patterns' => ['contactUs*']],
        ['label' => 'Store Location', 'icon' => 'fa-location-dot', 'url' => '/storeLocation', 'patterns' => ['storeLocation*']]
    ];
@endphp

<header class="vn-header">
    <div class="vn-topbar">
        <div class="vn-container vn-topbar-inner">

            {{-- Website Branding --}}
            <a href="{{ url('/') }}" class="vn-brand">
                <div class="vn-brand-logo">
                    <img src="{{ $websiteSettings->logo_url }}" alt="{{ $websiteSettings->website_name }}">
                </div>
                <div class="vn-brand-text">
                    <strong>{{ $websiteSettings->website_name }}</strong>
                    <span>Your Trusted IT Partner</span>
                </div>
            </a>

            {{-- Account Actions --}}
            <div class="vn-account-actions">
                <a href="{{ url('/login') }}" class="vn-login-btn">
                    <i class="fas fa-user"></i>
                    <span>Login</span>
                </a>

                <a href="{{ url('/register') }}" class="vn-register-btn">
                    <i class="fas fa-user-plus"></i>
                    <span>Register</span>
                </a>

                <button type="button" class="vn-menu-toggle" id="visitorMenuToggle" aria-label="Open navigation" aria-controls="visitorNavigation" aria-expanded="false">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Main Navigation --}}
    <nav class="vn-navigation" id="visitorNavigation" aria-label="Main navigation">
        <div class="vn-container vn-nav-inner">
            @foreach($navigationItems as $item)
                @php
                    $isActive = !empty($item['patterns']) && request()->is(...$item['patterns']);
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
        const menuToggle = document.getElementById('visitorMenuToggle');
        const navigation = document.getElementById('visitorNavigation');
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