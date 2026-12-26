@once
<link rel="stylesheet" href="{{ $versionedAsset('css/additional-sections.css') }}">
@endonce

<section class="section-wrapper ws-extra ws-extra--{{ $theme }} ws-extra--{{ $type }}" data-section-id="{{ $sectionId }}" @if(!$isBuilder && in_array($type, ['brands', 'services', 'benefits', 'faq', 'stores'], true) && ($type === 'stores' ? $stores->isEmpty() : empty($items))) hidden @endif>
    <div class="ws-extra-inner">
        @if(!in_array($type, ['image_text', 'cta'], true))
            <header class="ws-extra-heading">
                <h2 data-ws-section-field="heading">{{ $sectionTitle }}</h2>
                @if(array_key_exists('subtitle', $content))
                    <p data-ws-section-field="subtitle">{{ $content['subtitle'] ?? '' }}</p>
                @endif
            </header>
        @endif

        @switch($type)
            @case('services')
                <div class="ws-extra-grid ws-service-grid">
                    @foreach($items as $item)
                        @php
                            $media = $imageUrl($item['image'] ?? null);
                        @endphp
                        <article class="ws-extra-card ws-service-card">
                            @if($media)
                                <img class="ws-service-image" src="{{ $media }}" alt="{{ $item['title'] ?? '' }}" loading="lazy">
                            @endif
                            <div class="ws-extra-card-body">
                                <h3 data-ws-section-field="items.{{ $item['id'] }}.title">{{ $item['title'] ?? '' }}</h3>
                                <p data-ws-section-field="items.{{ $item['id'] }}.description">{{ $item['description'] ?? '' }}</p>
                                <a class="ws-extra-link" href="{{ $resolveUrl($item['button_url'] ?? '/service') }}"><span data-ws-section-field="items.{{ $item['id'] }}.button_text">{{ $item['button_text'] ?? 'Book Service' }}</span><span aria-hidden="true">→</span></a>
                            </div>
                        </article>
                    @endforeach
                </div>
                @break

            @case('benefits')
                <div class="ws-extra-grid ws-benefit-grid">
                    @foreach($items as $item)
                        @php
                            $icon = [
                                'box' => 'fa-box',
                                'headset' => 'fa-headset',
                                'shield' => 'fa-shield-alt',
                                'chat' => 'fa-comments',
                                'truck' => 'fa-truck',
                                'tools' => 'fa-tools',
                                'check' => 'fa-check-circle',
                                'clock' => 'fa-clock',
                            ][$item['icon'] ?? 'check'] ?? 'fa-check-circle';
                        @endphp
                        <article class="ws-extra-card ws-benefit-card">
                            <span class="ws-benefit-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
                            <div>
                                <h3 data-ws-section-field="items.{{ $item['id'] }}.title">{{ $item['title'] ?? '' }}</h3>
                                <p data-ws-section-field="items.{{ $item['id'] }}.description">{{ $item['description'] ?? '' }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
                @break

            @case('image_text')
                @php
                    $media = $imageUrl($content['image'] ?? null);
                @endphp
                <article class="ws-image-text {{ ($content['image_position'] ?? 'left') === 'right' ? 'ws-image-right' : '' }} {{ !$media ? 'ws-no-media' : '' }}">
                    @if($media)
                        <div class="ws-split-media"><img src="{{ $media }}" alt="{{ $content['image_alt'] ?? $sectionTitle }}" loading="lazy"></div>
                    @elseif($isBuilder)
                        <div class="ws-split-media ws-extra-placeholder">Add an image in Edit Settings</div>
                    @endif
                    <div class="ws-split-copy">
                        <h2 data-ws-section-field="heading">{{ $sectionTitle }}</h2>
                        <p data-ws-section-field="description">{{ $content['description'] ?? '' }}</p>
                        <a href="{{ $resolveUrl($content['button_url'] ?? '/shop') }}" class="ws-extra-button" data-ws-section-field="button_text">{{ $content['button_text'] ?? 'Explore Products' }}</a>
                    </div>
                </article>
                @break

            @case('brands')
                <div class="ws-brand-grid">
                    @foreach($items as $item)
                        @php
                            $media = $imageUrl($item['image'] ?? null);
                        @endphp
                        <article class="ws-brand-card">
                            @if(!empty($item['link']))
                                <a class="ws-brand-media" href="{{ $resolveUrl($item['link']) }}" aria-label="{{ $item['name'] ?? 'Brand' }}">
                                    @if($media)<img src="{{ $media }}" alt="{{ $item['name'] ?? '' }}" loading="lazy">@else<span>{{ $item['name'] ?? '' }}</span>@endif
                                </a>
                            @else
                                <div class="ws-brand-media">@if($media)<img src="{{ $media }}" alt="{{ $item['name'] ?? '' }}" loading="lazy">@else<span>{{ $item['name'] ?? '' }}</span>@endif</div>
                            @endif
                            <p data-ws-section-field="items.{{ $item['id'] }}.name">{{ $item['name'] ?? '' }}</p>
                        </article>
                    @endforeach
                </div>
                @break

            @case('stores')
                <div class="ws-extra-grid ws-store-grid">
                    @foreach($stores as $store)
                        @php
                            $media = $imageUrl($store->image);
                        @endphp
                        <article class="ws-extra-card ws-store-card">
                            @if($media)<img class="ws-store-image" src="{{ $media }}" alt="{{ $store->store_name }}" loading="lazy">@endif
                            <div class="ws-extra-card-body">
                                <h3>{{ $store->store_name }}</h3>
                                <p class="ws-store-address">{{ $store->address }}, {{ $store->postcode }} {{ $store->city }}, {{ $store->state }}</p>
                                @if($store->phone_number)<p class="ws-store-meta"><i class="fas fa-phone" aria-hidden="true"></i> {{ $store->phone_number }}</p>@endif
                                @php
                                    $dayNames = [1=>'Mon',2=>'Tue',3=>'Wed',4=>'Thu',5=>'Fri',6=>'Sat',7=>'Sun'];
                                    $days = json_decode($store->getRawOriginal('operating_days') ?? '[]', true);
                                    $dayLabels = [];
                                    foreach((array)$days as $day) {
                                        if(is_numeric($day) && isset($dayNames[(int)$day])) $dayLabels[] = $dayNames[(int)$day];
                                    }
                                @endphp
                                @if($dayLabels)<p class="ws-store-meta">{{ implode(', ', $dayLabels) }}</p>@endif
                                <p class="ws-store-meta"><i class="fas fa-clock" aria-hidden="true"></i> {{ substr((string)$store->getRawOriginal('opening_time'), 0, 5) }} – {{ substr((string)$store->getRawOriginal('closing_time'), 0, 5) }}</p>
                                <a class="ws-extra-link" href="{{ $resolveUrl('/storeLocation') }}">Store details <span aria-hidden="true">→</span></a>
                            </div>
                        </article>
                    @endforeach
                </div>
                @if($stores->isNotEmpty())
                    <div class="ws-extra-bottom"><a href="{{ $resolveUrl('/storeLocation') }}" class="ws-extra-button ws-extra-outline">View All Stores</a></div>
                @endif
                @break

            @case('faq')
                <div class="ws-faq-list">
                    @foreach($items as $item)
                        <details class="ws-faq-item" @if($isBuilder) open @endif>
                            <summary><span data-ws-section-field="items.{{ $item['id'] }}.question">{{ $item['question'] ?? '' }}</span><span class="ws-faq-toggle" aria-hidden="true"></span></summary>
                            <div class="ws-faq-answer"><p data-ws-section-field="items.{{ $item['id'] }}.answer">{{ $item['answer'] ?? '' }}</p></div>
                        </details>
                    @endforeach
                </div>
                @break

            @case('cta')
                @php
                    $media = $imageUrl($content['image'] ?? null);
                @endphp
                @php
                    $style = in_array(
                        $content['background_style'] ?? '',
                        ['primary', 'dark', 'light'],
                        true
                    ) ? $content['background_style'] : 'primary';
                @endphp
                <article class="ws-cta-panel ws-cta-{{ $style }} {{ $media ? 'ws-cta-has-image' : '' }}">
                    <div class="ws-cta-copy">
                        <h2 data-ws-section-field="heading">{{ $sectionTitle }}</h2>
                        <p data-ws-section-field="description">{{ $content['description'] ?? '' }}</p>
                        <div class="ws-cta-actions">
                            <a class="ws-extra-button" href="{{ $resolveUrl($content['button_url'] ?? '/shop') }}" data-ws-section-field="button_text">{{ $content['button_text'] ?? 'Shop Now' }}</a>
                            <a class="ws-extra-button ws-extra-outline" href="{{ $resolveUrl($content['secondary_button_url'] ?? '/contactUs') }}" data-ws-section-field="secondary_button_text">{{ $content['secondary_button_text'] ?? 'Contact Us' }}</a>
                        </div>
                    </div>
                    @if($media)<img class="ws-cta-image" src="{{ $media }}" alt="" loading="lazy">@endif
                </article>
                @break
        @endswitch

        @if($isBuilder && ((in_array($type, ['services', 'benefits', 'brands', 'faq'], true) && empty($items)) || ($type === 'stores' && $stores->isEmpty())))
            <p class="ws-extra-empty">No items to display. Update this section in Edit Settings.</p>
        @endif
    </div>
</section>
