@php
    $navigationGroups = [
        'Overview' => [
            [
                'label' => 'Dashboard',
                'icon' => 'bi-speedometer2',
                'url' => '/superadminHomePage',
                'patterns' => ['superadminHomePage']
            ]
        ],
        'Business Management' => [
            [
                'label' => 'Manage Staff',
                'icon' => 'bi-people',
                'url' => '/superadmin/staffList',
                'patterns' => ['superadmin/staffList*']
            ],
            [
                'label' => 'Manage Products',
                'icon' => 'bi-box-seam',
                'url' => '/superadmin/productList',
                'patterns' => ['superadmin/productList*']
            ],
            [
                'label' => 'Manage Categories',
                'icon' => 'bi-grid',
                'url' => '/superadmin/categoryList',
                'patterns' => ['superadmin/categoryList*']
            ],
            [
                'label' => 'Manage Orders',
                'icon' => 'bi-cart3',
                'url' => '/superadmin/orderList',
                'patterns' => ['superadmin/orderList*']
            ]
        ],
        'Customer Support' => [
            [
                'label' => 'Service Requests',
                'icon' => 'bi-tools',
                'url' => '/superadmin/serviceRequestList',
                'patterns' => ['superadmin/serviceRequestList*']
            ],
            [
                'label' => 'Customer Messages',
                'icon' => 'bi-envelope',
                'url' => '/superadmin/customerMessages',
                'patterns' => ['superadmin/customerMessages*']
            ]
        ],
        'Website Management' => [
            [
                'label' => 'Website Pages',
                'icon' => 'bi-window-stack',
                'url' => '/superadmin/pageList',
                'patterns' => ['superadmin/pageList*', 'superadmin/pageBuilder*', 'superadmin/webEditor*']
            ],
            [
                'label' => 'Website Settings',
                'icon' => 'bi-gear',
                'url' => '/superadmin/websiteSettings',
                'patterns' => ['superadmin/websiteSettings*']
            ],
            [
                'label' => 'Theme Management',
                'icon' => 'bi-palette',
                'url' => '/superadmin/themeManagement',
                'patterns' => ['superadmin/themeManagement*']
            ],
            [
                'label' => 'Store Management',
                'icon' => 'bi-shop',
                'url' => '/superadmin/storeList',
                'patterns' => ['superadmin/storeList*']
            ]
        ]
    ];
@endphp

<div class="sa-mobile-header">
    <a href="{{ url('/superadminHomePage') }}" class="sa-mobile-brand">
        <img src="{{ $websiteSettings->logo_url }}" alt="{{ $websiteSettings->website_name }}">
        <strong>{{ $websiteSettings->website_name }}</strong>
    </a>
    <button type="button" id="saMenuToggle" class="sa-menu-toggle" aria-label="Open navigation" aria-controls="saSidebar" aria-expanded="false">
        <i class="bi bi-list"></i>
    </button>
</div>

<div class="sa-sidebar-overlay" id="saSidebarOverlay"></div>

<aside class="sidebar sa-sidebar" id="saSidebar">
    {{-- Brand --}}
    <div class="sa-sidebar-header">
        <a href="{{ url('/superadminHomePage') }}" class="sa-brand">
            <div class="sa-brand-logo">
                <img src="{{ $websiteSettings->logo_url }}" alt="{{ $websiteSettings->website_name }}">
            </div>
            <div class="sa-brand-info">
                <strong>{{ $websiteSettings->website_name }}</strong>
                <span>ADMIN PANEL</span>
            </div>
        </a>
        <button type="button" class="sa-close-btn" id="saCloseSidebar" aria-label="Close navigation">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    {{-- Scrollable Navigation --}}
    <nav class="sa-sidebar-navigation" id="saSidebarNavigation" aria-label="Superadmin navigation">
        @foreach($navigationGroups as $groupName => $items)
            <div class="sa-nav-group">
                <div class="sa-nav-heading">{{ $groupName }}</div>
                @foreach($items as $item)
                    @php
                        $isActive = request()->is(...$item['patterns']);
                    @endphp
                    <a href="{{ url($item['url']) }}" class="sa-nav-link {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>
                        <i class="bi {{ $item['icon'] }}"></i>
                        <span>{{ $item['label'] }}</span>
                        @if(
                            $item['url'] === '/superadmin/orderList' &&
                            ($pendingRefundOrderCount ?? 0) > 0
                        )

                            <span
                                class="badge rounded-pill bg-danger ms-auto"
                                aria-label="{{ $pendingRefundOrderCount }} pending refund requests"
                                style="flex: 0 0 auto; min-width: 24px;"
                            >
                                {{ $pendingRefundOrderCount > 99
                                    ? '99+'
                                    : $pendingRefundOrderCount }}
                            </span>

                        @endif
                        @if($isActive)
                            <i class="bi bi-chevron-right sa-active-arrow"></i>
                        @endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    {{-- Fixed Footer --}}
    <div class="sa-sidebar-footer">
        <div class="sa-admin-profile">
            <div class="sa-admin-avatar">
                <i class="bi bi-shield-check"></i>
            </div>
            <div class="sa-admin-info">
                <strong>Superadmin</strong>
                <span>Administrator</span>
            </div>
        </div>
        <form id="superadminLogoutForm" action="{{ route('logout') }}" method="POST" hidden>
            @csrf
        </form>
        <button type="submit" form="superadminLogoutForm" class="sa-logout-btn">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </button>
    </div>
</aside>

<script>
    (function() {
        const sidebar = document.getElementById('saSidebar');
        const navigation = document.getElementById('saSidebarNavigation');
        const overlay = document.getElementById('saSidebarOverlay');
        const menuToggle = document.getElementById('saMenuToggle');
        const closeButton = document.getElementById('saCloseSidebar');

        function openSidebar() {
            sidebar.classList.add('sa-open');
            overlay.classList.add('sa-visible');
            document.body.classList.add('sa-sidebar-open');
            menuToggle.setAttribute('aria-expanded', 'true');
            closeButton.focus();
        }

        function closeSidebar(restoreFocus = true) {
            sidebar.classList.remove('sa-open');
            overlay.classList.remove('sa-visible');
            document.body.classList.remove('sa-sidebar-open');
            menuToggle.setAttribute('aria-expanded', 'false');

            if(restoreFocus && window.innerWidth <= 768) {
                menuToggle.focus();
            }
        }

        menuToggle.addEventListener('click', openSidebar);
        closeButton.addEventListener('click', () => closeSidebar());
        overlay.addEventListener('click', () => closeSidebar());

        document.addEventListener('keydown', function(event) {
            if(event.key === 'Escape' && sidebar.classList.contains('sa-open')) {
                closeSidebar();
            }
        });

        window.addEventListener('resize', function() {
            if(window.innerWidth > 768) {
                closeSidebar(false);
            }
        });

        const activeLink = navigation.querySelector('.sa-nav-link.active');

        if(activeLink) {
            const linkRect = activeLink.getBoundingClientRect();
            const navRect = navigation.getBoundingClientRect();

            if(linkRect.bottom > navRect.bottom) {
                navigation.scrollTop += linkRect.bottom - navRect.bottom + 15;
            } else if(linkRect.top < navRect.top) {
                navigation.scrollTop -= navRect.top - linkRect.top + 15;
            }
        }
    })();
</script>