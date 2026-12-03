@php
    $previewProducts = [
        ['name' => 'Professional Laptop', 'price' => '2,399.00', 'icon' => 'bi-laptop'],
        ['name' => 'Wireless Mouse', 'price' => '129.00', 'icon' => 'bi-mouse'],
        ['name' => 'Mechanical Keyboard', 'price' => '249.00', 'icon' => 'bi-keyboard']
    ];
@endphp

<div class="tm-demo tm-demo-{{ $previewTheme }}">

    @if($previewTheme === 'classic_tech')
        {{-- Classic Tech Layout --}}
        <div class="tm-demo-classic-header">
            <div class="tm-demo-brand">
                <img src="{{ $websiteSettings->logo_url }}" alt="">
                <div>
                    <strong>{{ $websiteSettings->website_name }}</strong>
                    <small>Your Trusted IT Partner</small>
                </div>
            </div>
            <div class="tm-demo-account">
                <span>Login</span>
                <span class="tm-demo-button">Register</span>
            </div>
        </div>

        <div class="tm-demo-classic-nav">
            <span>Home</span>
            <span>Shopping</span>
            <span>Service</span>
            <span>Contact Us</span>
            <span>Stores</span>
        </div>

        <div class="tm-demo-classic-hero">
            <div>
                <small>YOUR TRUSTED IT PARTNER</small>
                <h2>Your Technology.<br>Our Expertise.</h2>
                <p>Discover quality products and professional services.</p>
                <span class="tm-demo-button">Shop Now</span>
            </div>
            <i class="bi bi-pc-display-horizontal"></i>
        </div>

        <div class="tm-demo-products">
            <h3>Latest Products</h3>
            <div class="tm-demo-classic-grid">
                @foreach($previewProducts as $product)
                    <div class="tm-demo-product">
                        <div class="tm-demo-product-image"><i class="bi {{ $product['icon'] }}"></i></div>
                        <strong>{{ $product['name'] }}</strong>
                        <span>RM {{ $product['price'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

    @elseif($previewTheme === 'corporate')
        {{-- Corporate Professional Layout --}}
        <div class="tm-demo-corporate-top">
            <span><i class="bi bi-telephone"></i> Contact Our Team</span>
            <span>Professional Solutions</span>
        </div>

        <div class="tm-demo-corporate-header">
            <div class="tm-demo-brand">
                <img src="{{ $websiteSettings->logo_url }}" alt="">
                <strong>{{ $websiteSettings->website_name }}</strong>
            </div>
            <div class="tm-demo-corporate-nav">
                <span>Home</span>
                <span>Products</span>
                <span>Services</span>
                <span>Contact</span>
            </div>
            <span class="tm-demo-button">Client Login</span>
        </div>

        <div class="tm-demo-corporate-hero">
            <div>
                <small>EMPOWERING YOUR BUSINESS</small>
                <h2>Technology that moves your business forward.</h2>
                <p>Reliable solutions. Professional expertise.</p>
                <span class="tm-demo-button">Explore Solutions</span>
            </div>

            <div class="tm-demo-corporate-visual">
                <i class="bi bi-buildings"></i>
                <i class="bi bi-pc-display"></i>
            </div>
        </div>

        <div class="tm-demo-corporate-services">
            <div><i class="bi bi-headset"></i><span>IT Support</span></div>
            <div><i class="bi bi-diagram-3"></i><span>Business Solutions</span></div>
            <div><i class="bi bi-shield-check"></i><span>Reliable Service</span></div>
        </div>

        <div class="tm-demo-products">
            <h3>Solutions for your business</h3>

            @foreach(array_slice($previewProducts, 0, 2) as $product)
                <div class="tm-demo-horizontal-product">
                    <div class="tm-demo-product-image"><i class="bi {{ $product['icon'] }}"></i></div>
                    <div>
                        <small>PROFESSIONAL SOLUTIONS</small>
                        <strong>{{ $product['name'] }}</strong>
                        <span>RM {{ $product['price'] }}</span>
                    </div>
                    <i class="bi bi-arrow-right"></i>
                </div>
            @endforeach
        </div>

    @elseif($previewTheme === 'minimalist')
        {{-- Premium Minimalist Layout --}}
        <div class="tm-demo-minimal-top">Thoughtfully selected. Beautifully designed.</div>

        <div class="tm-demo-minimal-header">
            <div><i class="bi bi-list"></i><i class="bi bi-search"></i></div>
            <div class="tm-demo-minimal-brand">
                <img src="{{ $websiteSettings->logo_url }}" alt="">
                <strong>{{ $websiteSettings->website_name }}</strong>
            </div>
            <div><i class="bi bi-person"></i><i class="bi bi-bag"></i></div>
        </div>

        <div class="tm-demo-minimal-nav">
            <span>Discover</span>
            <span>Collection</span>
            <span>Services</span>
            <span>Our Stores</span>
        </div>

        <div class="tm-demo-minimal-hero">
            <small>THE ESSENTIAL COLLECTION</small>
            <h2>Designed for everyday excellence.</h2>
            <p>Technology, thoughtfully selected.</p>
            <span class="tm-demo-button">Discover the Collection</span>

            <div class="tm-demo-minimal-visual">
                <i class="bi bi-laptop"></i>
                <i class="bi bi-mouse"></i>
            </div>
        </div>

        <div class="tm-demo-products">
            <h3>The Collection</h3>
            <div class="tm-demo-minimal-grid">
                @foreach(array_slice($previewProducts, 0, 2) as $product)
                    <div class="tm-demo-minimal-product">
                        <div class="tm-demo-product-image"><i class="bi {{ $product['icon'] }}"></i></div>
                        <strong>{{ $product['name'] }}</strong>
                        <span>RM {{ $product['price'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>