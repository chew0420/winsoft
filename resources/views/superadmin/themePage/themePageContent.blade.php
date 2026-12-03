<main class="main-content tm-page">
    <div class="tm-breadcrumb">
        <a href="{{ url('/superadminHomePage') }}">Dashboard</a>
        <i class="bi bi-chevron-right"></i>
        <span>Website Management</span>
        <i class="bi bi-chevron-right"></i>
        <span>Theme Management</span>
    </div>

    {{-- Page Banner --}}
    <section class="tm-banner">
        <div>
            <span class="tm-eyebrow">WEBSITE CUSTOMIZATION</span>
            <h1>Theme Management</h1>
            <p>Choose a professional website template that reflects your brand identity.</p>
        </div>
        <i class="bi bi-palette tm-banner-icon"></i>
    </section>

    {{-- Notifications --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="status">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{-- Current Theme --}}
    <section class="tm-current-theme">
        <div class="tm-current-icon"><i class="bi bi-window-stack"></i></div>
        <div class="tm-current-info">
            <span>CURRENTLY ACTIVE THEME</span>
            <h2>{{ $themes[$currentTheme]['name'] }}</h2>
            <p>Applied to the Visitor and Customer storefronts.</p>
        </div>

        <div class="tm-current-actions">
            <span class="tm-active-badge"><i class="bi bi-check-circle-fill"></i> Published</span>

            @if($currentTheme !== config('themes.default'))
                <button type="button" class="tm-outline-btn" data-bs-toggle="modal" data-bs-target="#resetThemeModal"><i class="bi bi-arrow-counterclockwise"></i> Reset Default</button>
            @endif
        </div>
    </section>

    {{-- Theme Library --}}
    <div class="tm-section-heading">
        <div>
            <h2>Theme Library</h2>
            <p>Select from {{ count($themes) }} professionally designed website templates.</p>
        </div>
        <span class="tm-library-count">{{ count($themes) }} Templates</span>
    </div>

    <div class="tm-theme-grid">
        @foreach($themes as $key => $theme)
            <article class="tm-theme-card {{ $currentTheme === $key ? 'tm-theme-active' : '' }}">
                <div class="tm-preview-wrapper">
                    @include('superadmin.themePage.themePreview', ['previewTheme' => $key])

                    @if($currentTheme === $key)
                        <span class="tm-preview-badge"><i class="bi bi-check-circle-fill"></i> Active Theme</span>
                    @endif
                </div>

                <div class="tm-theme-body">
                    <div class="tm-theme-title">
                        <div>
                            <h3>{{ $theme['name'] }}</h3>
                            <span>{{ $theme['tagline'] }}</span>
                        </div>
                    </div>

                    <p class="tm-theme-description">{{ $theme['description'] }}</p>

                    <div class="tm-color-palette">
                        @foreach($theme['colors'] as $color)
                            <span style="background: {{ $color }}" title="{{ $color }}"></span>
                        @endforeach
                    </div>

                    <div class="tm-industry">
                        <i class="bi bi-building"></i>
                        <span>{{ $theme['industry'] }}</span>
                    </div>

                    <div class="tm-feature-list">
                        @foreach($theme['features'] as $feature)
                            <div><i class="bi bi-check2"></i><span>{{ $feature }}</span></div>
                        @endforeach
                    </div>

                    <div class="tm-theme-actions">
                        <button type="button" class="tm-outline-btn" data-bs-toggle="modal" data-bs-target="#previewTheme-{{ $key }}"><i class="bi bi-eye"></i> Preview</button>

                        @if($currentTheme === $key)
                            <button type="button" class="tm-disabled-btn" disabled><i class="bi bi-check-lg"></i> Applied</button>
                        @elseif($theme['ready'])
                            <button type="button" class="tm-primary-btn" data-bs-toggle="modal" data-bs-target="#applyTheme-{{ $key }}">Apply Theme</button>
                        @else
                            <button type="button" class="tm-disabled-btn" disabled>Coming Soon</button>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Information --}}
    <section class="tm-information">
        <i class="bi bi-shield-check"></i>
        <div>
            <h3>Your business data stays safe</h3>
            <p>Changing your website template only affects its appearance. Products, customer accounts, orders, service requests and Page Builder content remain unchanged.</p>
        </div>
    </section>
</main>

{{-- Preview Modals --}}
@foreach($themes as $key => $theme)
    <div class="modal fade" id="previewTheme-{{ $key }}" tabindex="-1" aria-hidden="true" aria-labelledby="previewTitle-{{ $key }}">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content tm-modal">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="previewTitle-{{ $key }}">{{ $theme['name'] }}</h5>
                        <small class="text-muted">Template concept preview</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="tm-large-preview">
                        @include('superadmin.themePage.themePreview', ['previewTheme' => $key])
                    </div>

                    <p class="tm-preview-caption">This preview demonstrates the template's visual structure. Your actual products, branding and Page Builder content will be used on the storefront.</p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="tm-outline-btn" data-bs-dismiss="modal">Close Preview</button>
                </div>
            </div>
        </div>
    </div>

    @if($theme['ready'] && $currentTheme !== $key)
        <div class="modal fade" id="applyTheme-{{ $key }}" tabindex="-1" aria-hidden="true" aria-labelledby="applyTitle-{{ $key }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content tm-modal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="applyTitle-{{ $key }}">Apply {{ $theme['name'] }}?</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <form method="post" action="{{ url('/superadmin/themeManagement/update') }}">
                        @csrf
                        <input type="hidden" name="theme" value="{{ $key }}">

                        <div class="modal-body">
                            <p>This template will become the active design for both the Visitor and Customer websites.</p>
                            <p class="text-muted mb-0">Your existing business data and website content will not be changed.</p>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="tm-outline-btn" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="tm-primary-btn"><i class="bi bi-check-lg"></i> Confirm & Apply</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endforeach

{{-- Reset Default Modal --}}
<div class="modal fade" id="resetThemeModal" tabindex="-1" aria-hidden="true" aria-labelledby="resetThemeTitle">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content tm-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="resetThemeTitle">Restore Default Theme?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="post" action="{{ url('/superadmin/themeManagement/update') }}">
                @csrf
                <input type="hidden" name="theme" value="{{ config('themes.default') }}">

                <div class="modal-body">
                    <p class="mb-0">Your storefront will return to the original Classic Tech design. All website content and business data will be preserved.</p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="tm-outline-btn" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="tm-primary-btn">Restore Classic Tech</button>
                </div>
            </form>
        </div>
    </div>
</div>