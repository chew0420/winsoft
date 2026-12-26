@php
    $navigationGroups = [
        'Job Management' => [
            [
                'label' => 'Job List',
                'icon' => 'bi-file-person',
                'url' => '/technicianHomePage',
                'patterns' => ['technicianHomePage']
            ],
            [
                'label' => 'Job History',
                'icon' => 'bi-clock-history',
                'url' => '/technician/jobHistory',
                'patterns' => ['technician/jobHistory*']
            ]
        ]
    ];
@endphp

{{-- Keep the original Technician assets available on both pages. --}}
<link href="{{ $versionedAsset('css/technician.css') }}" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

<div class="tn-mobile-header">
    <a href="{{ url('/technicianHomePage') }}" class="tn-mobile-brand">
        <img src="{{ $websiteSettings->logo_url }}" alt="{{ $websiteSettings->website_name }}">
        <strong>{{ $websiteSettings->website_name }}</strong>
    </a>
    <button type="button" id="tnMenuToggle" class="tn-menu-toggle"
            aria-label="Open navigation" aria-controls="tnSidebar" aria-expanded="false">
        <i class="bi bi-list"></i>
    </button>
</div>

<div class="tn-sidebar-overlay" id="tnSidebarOverlay" aria-hidden="true"></div>

<aside class="sidebar tn-sidebar" id="tnSidebar">
    <div class="tn-sidebar-header">
        <a href="{{ url('/technicianHomePage') }}" class="tn-brand">
            <div class="tn-brand-logo">
                <img src="{{ $websiteSettings->logo_url }}" alt="{{ $websiteSettings->website_name }}">
            </div>
            <div class="tn-brand-info">
                <strong>{{ $websiteSettings->website_name }}</strong>
                <span>TECHNICIAN PANEL</span>
            </div>
        </a>
        <button type="button" class="tn-close-btn" id="tnCloseSidebar" aria-label="Close navigation">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <nav class="tn-sidebar-navigation" id="tnSidebarNavigation" aria-label="Technician navigation">
        @foreach($navigationGroups as $groupName => $items)
            <div class="tn-nav-group">
                <div class="tn-nav-heading">{{ $groupName }}</div>
                @foreach($items as $item)
                    @php
                        $isActive = request()->is(...$item['patterns']);
                    @endphp

                    <a href="{{ url($item['url']) }}"
                       class="tn-nav-link {{ $isActive ? 'active' : '' }}"
                       @if($isActive) aria-current="page" @endif>
                        <i class="bi {{ $item['icon'] }}"></i>
                        <span>{{ $item['label'] }}</span>
                        @if($isActive)
                            <i class="bi bi-chevron-right tn-active-arrow"></i>
                        @endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    <div class="tn-sidebar-footer">
        <div class="tn-admin-profile">
            <div class="tn-admin-avatar">
                <i class="bi bi-tools"></i>
            </div>
            <div class="tn-admin-info">
                <strong>Technician</strong>
                <span>Service Technician</span>
            </div>
        </div>

        <form id="technicianLogoutForm" action="{{ route('logout') }}" method="POST" hidden>
            @csrf
        </form>
        <button type="submit" form="technicianLogoutForm" class="tn-logout-btn">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </button>
    </div>
</aside>

{{-- Load Bootstrap only if the containing page has not already loaded it. --}}
<script>
    (function() {
        window.addEventListener('load', function() {
            if (!window.bootstrap) {
                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js';
                document.head.appendChild(script);
            }
        }, { once: true });

        const sidebar = document.getElementById('tnSidebar');
        const navigation = document.getElementById('tnSidebarNavigation');
        const overlay = document.getElementById('tnSidebarOverlay');
        const menuToggle = document.getElementById('tnMenuToggle');
        const closeButton = document.getElementById('tnCloseSidebar');

        if (!sidebar || !navigation || !overlay || !menuToggle || !closeButton) {
            return;
        }

        function openSidebar() {
            sidebar.classList.add('tn-open');
            overlay.classList.add('tn-visible');
            document.body.classList.add('tn-sidebar-open');
            menuToggle.setAttribute('aria-expanded', 'true');
            closeButton.focus();
        }

        function closeSidebar(restoreFocus = true) {
            sidebar.classList.remove('tn-open');
            overlay.classList.remove('tn-visible');
            document.body.classList.remove('tn-sidebar-open');
            menuToggle.setAttribute('aria-expanded', 'false');

            if (restoreFocus && window.innerWidth <= 768) {
                menuToggle.focus();
            }
        }

        menuToggle.addEventListener('click', openSidebar);
        closeButton.addEventListener('click', () => closeSidebar());
        overlay.addEventListener('click', () => closeSidebar());

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && sidebar.classList.contains('tn-open')) {
                closeSidebar();
            }
        });

        navigation.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    closeSidebar(false);
                }
            });
        });

        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                closeSidebar(false);
            }
        });

        const activeLink = navigation.querySelector('.tn-nav-link.active');
        if (activeLink) {
            const linkRect = activeLink.getBoundingClientRect();
            const navRect = navigation.getBoundingClientRect();

            if (linkRect.bottom > navRect.bottom) {
                navigation.scrollTop += linkRect.bottom - navRect.bottom + 15;
            } else if (linkRect.top < navRect.top) {
                navigation.scrollTop -= navRect.top - linkRect.top + 15;
            }
        }
    })();
</script>
