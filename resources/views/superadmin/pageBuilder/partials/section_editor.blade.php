@php
    $content = $section->content ?? [];
    $type = $section->section_type;
    $sectionLabels = [
        'hero' => ['Hero Banner', 'bi-images', 'Manage carousel images and playback.'],
        'products' => ['Products Grid', 'bi-grid', 'Choose how many products to display.'],
        'categories' => ['Categories', 'bi-tags', 'Choose how many categories to display.'],
        'banner' => ['Banner', 'bi-card-image', 'Manage the banner destination and description.'],
        'featured' => ['Featured Products', 'bi-star', 'Choose the products to showcase.'],
        'custom_html' => ['Custom HTML', 'bi-code-slash', 'Manage the custom content of this section.']
    ];
    [$label, $icon, $description] = $sectionLabels[$type] ?? ['Section', 'bi-layout-text-window', 'Manage section settings.'];
@endphp

<style>
    #editModal .se-panel { border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 18px; background: #fff; }
    #editModal .se-header { display: flex; gap: 12px; align-items: center; padding-bottom: 16px; margin-bottom: 18px; border-bottom: 1px solid #e2e8f0; }
    #editModal .se-icon { flex: 0 0 42px; height: 42px; display: grid; place-items: center; color: #2563eb; background: #eff6ff; border-radius: 10px; font-size: 19px; }
    #editModal .se-header h6 { margin: 0 0 4px; font-weight: 700; color: #1f2937; }
    #editModal .se-header p { font-size: 12px; margin: 0; color: #64748b; }
    #editModal .se-heading { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 12px; }
    #editModal .se-heading h6 { margin: 0; color: #334155; font-size: 13px; font-weight: 700; }
    #editModal .se-count { color: #475569; font-size: 12px; background: #f1f5f9; padding: 4px 8px; border-radius: 6px; }
    #editModal .se-slides { display: grid; gap: 9px; }
    #editModal .se-slide { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 9px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; }
    #editModal .se-slide img { width: 100px; height: 64px; object-fit: cover; background: #e2e8f0; border-radius: 5px; flex-shrink: 0; }
    #editModal .se-slide-info { flex: 1; min-width: 90px; overflow-wrap: anywhere; }
    #editModal .se-slide-info strong { display: block; color: #334155; font-size: 13px; }
    #editModal .se-slide-info small { display: block; color: #64748b; font-size: 11px; }
    #editModal .se-slide-actions { display: flex; gap: 5px; }
    #editModal .se-slide-actions button { width: 34px; height: 34px; padding: 0; border-radius: 6px; }
    #editModal .se-file-area { margin-top: 12px; padding: 13px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; }
    #editModal .se-file-area label { color: #334155; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
    #editModal .se-hint { padding: 10px 12px; border-radius: 7px; font-size: 12px; color: #475569; background: #eff6ff; line-height: 1.5; margin-bottom: 16px; }
    #editModal .se-settings-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start; }
    #editModal .se-switch { display: flex; align-items: center; gap: 10px; padding: 11px 0; font-size: 13px; color: #334155; }
    #editModal .se-switch .form-check-input { margin: 0; width: 2.2em; min-height: 1.15em; }
    #editModal .se-product-list { max-height: 310px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 8px; }
    #editModal .se-product { display: flex; align-items: center; gap: 10px; padding: 12px; border-bottom: 1px solid #e2e8f0; cursor: pointer; margin: 0; }
    #editModal .se-product:last-child { border-bottom: 0; }
    #editModal .se-product:hover { background: #f8fafc; }
    #editModal .se-product input { flex-shrink: 0; }
    #editModal .se-product-name { flex: 1; font-size: 13px; font-weight: 600; color: #334155; overflow-wrap: anywhere; min-width: 0; }
    #editModal .se-product-price { font-size: 12px; color: #475569; white-space: nowrap; }
    #editModal .se-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; padding-top: 16px; border-top: 1px solid #e2e8f0; }
    @media(max-width: 520px) {
        #editModal .se-settings-grid { grid-template-columns: 1fr; gap: 0; }
        #editModal .se-slide img { width: 75px; height: 54px; }
        #editModal .se-slide-actions { margin-left: auto; }
    }
</style>

<form id="sectionForm" class="section-editor-form" data-section-type="{{ $type }}" action="{{ $type === 'hero' ? route('superadmin.updateHeroCarousel', $section->section_id) : route('superadmin.updateSection', $section->section_id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="se-header">
        <div class="se-icon"><i class="bi {{ $icon }}"></i></div>
        <div><h6>{{ $label }} Settings</h6><p>{{ $description }}</p></div>
    </div>

    <div id="sectionSettingsError" class="alert alert-danger d-none" role="alert"></div>

    @if($type === 'hero')
        <div class="se-panel">
            <div class="se-heading"><h6>Banner Images</h6><span id="heroSlideCount" class="se-count">0 / 6</span></div>
            <div id="heroExistingImages" hidden>
                @foreach($section->heroImages() as $image)
                    <span data-existing-path="{{ $image }}" data-existing-url="{{ asset($image) }}"></span>
                @endforeach
            </div>
            <div id="heroSlides" class="se-slides"></div>
            <template id="heroSlideTemplate">
                <div class="se-slide">
                    <img alt="">
                    <div class="se-slide-info"><strong data-slide-label></strong><small data-slide-description></small></div>
                    <div class="se-slide-actions">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-slide-action="up" title="Move earlier" aria-label="Move earlier"><i class="bi bi-arrow-up"></i></button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-slide-action="down" title="Move later" aria-label="Move later"><i class="bi bi-arrow-down"></i></button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-slide-action="remove" title="Remove slide" aria-label="Remove slide"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
            </template>
            <div class="se-file-area">
                <label for="heroUploads">Add Banner Images</label>
                <input id="heroUploads" type="file" class="form-control" accept=".jpg,.jpeg,.png,.webp" multiple>
                <small class="editor-help">Up to 6 images. JPG, PNG or WEBP, maximum 2 MB each.</small>
            </div>
        </div>

        <div class="editor-field">
            <label for="heroButtonUrl">Button URL</label>
            <input id="heroButtonUrl" name="button_url" type="text" class="form-control" maxlength="500" value="{{ $content['button_url'] ?? '/shop' }}" required>
        </div>
        <div class="se-settings-grid">
            <div class="editor-field">
                <label for="heroSlideInterval">Slide Interval (seconds)</label>
                <input id="heroSlideInterval" name="interval_seconds" class="form-control" type="number" min="3" max="15" step="0.1" value="{{ $section->heroCarouselInterval() / 1000 }}" required>
            </div>
            <div class="editor-field">
                <label for="heroAutoplay">Automatic Playback</label>
                <div class="form-check form-switch se-switch"><input id="heroAutoplay" name="autoplay" type="checkbox" class="form-check-input" @checked($section->heroCarouselAutoplay())><span>Enable automatic slideshow</span></div>
            </div>
        </div>
        <div class="se-hint"><i class="bi bi-info-circle"></i> Edit the title, subtitle and button text directly in the Homepage Builder.</div>

    @elseif(in_array($type, ['products', 'categories'], true))
        <div class="editor-field">
            <label for="sectionLimit">{{ $type === 'products' ? 'Number of Products' : 'Number of Categories' }}</label>
            <input id="sectionLimit" data-setting="limit" type="number" class="form-control" min="1" max="{{ $type === 'products' ? 40 : 20 }}" step="1" value="{{ $content['limit'] ?? ($type === 'products' ? 8 : 6) }}" required>
        </div>
        <div class="se-hint"><i class="bi bi-info-circle"></i> Change the section heading directly in the Homepage Builder.</div>

    @elseif($type === 'featured')
        <div class="se-panel">
            <div class="se-heading"><h6>Selected Products</h6><span id="featuredSelectedCount" class="se-count">0 selected</span></div>
            <input type="search" id="featuredProductSearch" class="form-control mb-3" placeholder="Search products..." aria-label="Search featured products">
            <div class="se-product-list">
                @forelse($products as $product)
                    <label class="se-product">
                        <input type="checkbox" class="form-check-input" name="product_ids" value="{{ $product->product_id }}" @checked(in_array($product->product_id, $content['product_ids'] ?? []))>
                        <span class="se-product-name">{{ $product->name }}</span>
                        <span class="se-product-price">RM {{ number_format($product->price, 2) }}</span>
                    </label>
                @empty
                    <div class="p-3 text-muted small">No active products available.</div>
                @endforelse
            </div>
            <small id="featuredSearchEmpty" class="editor-help d-none">No matching products.</small>
            <small class="editor-help">Choose up to 40 active products. Uncheck all products to clear this section.</small>
        </div>
        <div class="se-hint"><i class="bi bi-info-circle"></i> Edit the section heading directly in the Homepage Builder.</div>

    @elseif($type === 'banner')
        <div class="editor-field">
            <label for="sectionBannerLink">Banner Link</label>
            <input id="sectionBannerLink" data-setting="link" type="text" class="form-control" maxlength="500" value="{{ $content['link'] ?? '#' }}" required>
        </div>
        <div class="editor-field">
            <label for="sectionBannerAlt">Image Alternative Text</label>
            <input id="sectionBannerAlt" data-setting="alt" type="text" class="form-control" maxlength="255" value="{{ $content['alt'] ?? 'Banner' }}">
            <small class="editor-help">Describe the image for accessibility.</small>
        </div>
        <div class="se-hint"><i class="bi bi-image"></i> Use Change Image on the banner section to replace its image.</div>

    @elseif($type === 'custom_html')
        <div class="editor-field">
            <label for="sectionCustomHtml">Custom HTML</label>
            <textarea id="sectionCustomHtml" data-setting="html" class="form-control editor-code" rows="12" maxlength="200000" spellcheck="false">{{ $content['html'] ?? '' }}</textarea>
            <small class="editor-help">
                Supported HTML and safe styling are allowed.
                Scripts and unsupported elements are automatically removed.
            </small>
        </div>
    @else
        <div class="alert alert-warning">This section type is not supported.</div>
    @endif

    <div class="se-actions">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary save-section-btn" @disabled(!isset($sectionLabels[$type]))><i class="bi bi-check-lg"></i> Save Settings</button>
    </div>
</form>
