@php
    $totalSections = $sections->count();
    $activeSections = $sections->filter(fn($section) => (bool) $section->is_active)->count();
@endphp

<div class="d-flex">
    <main class="main-content pl-page pb-page">
        <nav class="pl-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ url('/superadminHomePage') }}">Dashboard</a>
            <i class="bi bi-chevron-right"></i>
            <a href="{{ url('/superadmin/pageList') }}">Website Pages</a>
            <i class="bi bi-chevron-right"></i>
            <span>Page Builder</span>
        </nav>

        <section class="pl-banner pb-banner">
            <div class="pl-banner-content">
                <span>WEBSITE MANAGEMENT</span>
                <h1>{{ $page->page_name }}</h1>
                <p>Customize homepage content, arrange sections and preview website templates.</p>
            </div>
            <div class="pl-banner-icon"><i class="bi bi-layout-text-window-reverse"></i></div>
        </section>

        <div class="pl-stats-grid pb-stats">
            <div class="pl-stat-card">
                <div class="pl-stat-icon pl-icon-dark"><i class="bi bi-stack"></i></div>
                <div><span>Total Sections</span><h3>{{ $totalSections }}</h3></div>
            </div>
            <div class="pl-stat-card">
                <div class="pl-stat-icon pl-icon-blue"><i class="bi bi-eye"></i></div>
                <div><span>Active Sections</span><h3>{{ $activeSections }}</h3></div>
            </div>
            <div class="pl-stat-card">
                <div class="pl-stat-icon pl-icon-purple"><i class="bi bi-eye-slash"></i></div>
                <div><span>Hidden Sections</span><h3>{{ $totalSections - $activeSections }}</h3></div>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <div id="pbNotifications" class="pb-notifications" aria-live="polite"></div>

        <div class="pb-workspace">
            <aside class="pb-panel pb-add-panel">
                <div class="pb-panel-heading">
                    <div class="pb-panel-icon"><i class="bi bi-plus-square"></i></div>
                    <div><h2>Add Section</h2><p>Build your homepage layout.</p></div>
                </div>
                <form method="POST" action="{{ url('/superadmin/page/'.$page->page_id.'/addSection') }}" class="pb-add-form">
                    @csrf
                    <input type="hidden" name="page_id" value="{{ $page->page_id }}">
                    <div class="pb-field">
                        <label for="sectionTypeSelect">Section Type</label>
                        <select name="section_type" id="sectionTypeSelect" class="form-select" required>
                            <option value="">Select Section Type</option>

                            @foreach(\App\Models\tbl_page_section::supportedSectionTypes() as $type => $label)
                                <option value="{{ $type }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="sectionTypeInfo" class="section-type-info d-none">
                        <div class="section-type-info-icon"><i id="sectionTypeIcon" class="bi bi-layout-text-window"></i></div>
                        <div><strong id="sectionTypeName">Section</strong><p id="sectionTypeDescription"></p></div>
                    </div>
                    <div class="pb-field">
                        <label for="pbSectionTitle">Section Title <span>(optional)</span></label>
                        <input id="pbSectionTitle" type="text" name="title" class="form-control" placeholder="e.g. Featured Products">
                        <small>Identifies the section in the builder.</small>
                    </div>
                    <button type="submit" class="pb-btn pb-btn-primary pb-add-button"><i class="bi bi-plus-lg"></i> Add Section</button>
                </form>
                <div class="pb-hints">
                    <h3>Editing tips</h3>
                    <p><i class="bi bi-grip-vertical"></i><span>Drag a section by its handle to reorder it.</span></p>
                    <p><i class="bi bi-pencil"></i><span>Click editable text and select Save Text.</span></p>
                    <p><i class="bi bi-image"></i><span>Use Change Image to replace banner images.</span></p>
                </div>
            </aside>
            <section class="pb-panel pb-board">
                <div class="pb-board-header">
                    <div><h2>Page Sections</h2><p>Manage your homepage content and visibility.</p></div>
                    <div class="pb-board-actions">
                        <button type="button" class="pb-btn pb-btn-blue" onclick="previewPage()"><i class="bi bi-eye"></i> Draft Preview</button>
                        <button type="button" class="pb-btn pb-btn-primary" onclick="openThemePreview()"><i class="bi bi-palette"></i> Theme Preview</button>
                    </div>
                </div>
            <div id="sections-container">
                @if($sections->isEmpty())
                    <div class="pb-empty">
                        <i class="bi bi-layout-text-window"></i><h3>No sections yet</h3><p>Add a section to start building your homepage.</p>
                    </div>
                @else
                    @foreach($sections as $section)
                        <div
                            class="section-item {{ $section->is_active ? '' : 'pb-section-hidden' }}"
                            data-section-id="{{ $section->section_id }}"
                            data-section-type="{{ $section->section_type }}"
                            data-is-active="{{ $section->is_active ? 'true' : 'false' }}"
                        >

                            <div class="section-toolbar">

                                <div class="section-toolbar-left">

                                    <span
                                        class="drag-handle"
                                        title="Drag to reorder"
                                    >
                                        <i class="bi bi-grip-vertical"></i>
                                    </span>

                                    @php
                                        $sectionIcon = match($section->section_type) {
                                            'hero' => 'bi-image',
                                            'products' => 'bi-grid',
                                            'categories' => 'bi-tags',
                                            'banner' => 'bi-card-image',
                                            'featured' => 'bi-star',
                                            'custom_html' => 'bi-code-slash',
                                            'services' => 'bi-tools',
                                            'benefits' => 'bi-shield-check',
                                            'image_text' => 'bi-layout-split',
                                            'brands' => 'bi-award',
                                            'stores' => 'bi-shop',
                                            'faq' => 'bi-question-circle',
                                            'cta' => 'bi-megaphone',
                                            default => 'bi-layout-text-window'
                                        };

                                        $sectionLabel = \App\Models\tbl_page_section::supportedSectionTypes()[$section->section_type]
                                            ?? ucfirst($section->section_type);
                                    @endphp

                                    <div class="section-type-icon">
                                        <i class="bi {{ $sectionIcon }}"></i>
                                    </div>

                                    <div class="section-title-area">

                                        <strong>
                                            {{ $section->title ?: $sectionLabel }}
                                        </strong>

                                        <span class="section-type-label">
                                            {{ $sectionLabel }}
                                        </span>

                                    </div>

                                    @if($section->is_active)
                                        <span class="badge-status pb-active">
                                            Active
                                        </span>
                                    @else
                                        <span class="badge-status pb-hidden">
                                            Hidden
                                        </span>
                                    @endif

                                </div>


                                <div class="actions">

                                    <button type="button"
                                        class="pb-btn pb-btn-blue"
                                        onclick="editSection({{ $section->section_id }})"
                                        title="Edit Section">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>

                                    <button
                                        type="button"
                                        class="pb-btn pb-btn-neutral"
                                        onclick="toggleSection({{ $section->section_id }})"
                                        title="{{ $section->is_active ? 'Hide Section' : 'Show Section' }}" aria-label="{{ $section->is_active ? 'Hide Section' : 'Show Section' }}"
                                    >
                                        <i class="bi {{ $section->is_active ? 'bi-eye' : 'bi-eye-slash' }}"></i>
                                    </button>

                                    <button
                                        type="button"
                                        class="pb-btn pb-btn-danger"
                                        onclick="deleteSection({{ $section->section_id }})"
                                        title="Delete Section" aria-label="Delete Section"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>

                                </div>

                            </div>


                            <div class="section-preview">

                                @if($section->is_active)

                                    {!! $section->render(
                                        $page->page_name === 'Customer Home Page' ? 'customer' : 'visitor',
                                        'classic_tech'
                                    ) !!}

                                @else

                                    <div class="text-center text-muted py-4">
                                        <i class="bi bi-eye-slash fs-2 d-block mb-2"></i>
                                        This section is currently hidden.
                                    </div>

                                @endif

                            </div>


                            <div class="section-preview-label">
                                <div class="inline-edit-footer">
                                    <span>
                                        Section #{{ $section->section_id }}
                                    </span>

                                    <div class="inline-edit-actions">
                                        @if($section->is_active && in_array($section->section_type, ['hero', 'banner'], true))
                                            <input type="file" class="inline-image-input d-none" accept=".jpg,.jpeg,.png,.webp" onchange="uploadInlineImage(this)">

                                            <span class="inline-image-status"></span>

                                            <button type="button" class="pb-btn pb-btn-blue inline-image-btn" onclick="openInlineImagePicker(this)">
                                                <i class="bi bi-image"></i> Change Image
                                            </button>
                                        @endif

                                        @if($section->is_active && (
                                            in_array($section->section_type, ['hero', 'products', 'categories', 'featured'], true) ||
                                            array_key_exists($section->section_type, \App\Models\tbl_page_section::additionalSectionTypes())
                                        ))
                                            <span class="inline-edit-status">
                                                <i class="bi bi-pencil"></i> Click text to edit
                                            </span>

                                            <button type="button" class="pb-btn pb-btn-primary inline-save-btn" onclick="saveInlineSection(this)" disabled>
                                                <i class="bi bi-check-lg"></i> Save Text
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>

                        </div>
                    @endforeach
                @endif
            </div>
            </section>
        </div>
            <!-- Edit Modal -->
            <div class="modal fade" id="editModal" tabindex="-1">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Section</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" id="editModalBody">
                            <!-- Dynamic content -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Preview Modal -->
            <div class="modal fade" id="previewModal" tabindex="-1">
                <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Page Preview</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" id="previewModalBody">
                            <!-- Preview content -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Theme Preview Modal -->
            <div class="modal fade" id="themePreviewModal" tabindex="-1">
                <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-lg-down">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="bi bi-palette"></i> Homepage Theme Preview
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <div class="theme-preview-toolbar">
                            <div>
                                <label for="previewTheme">Website Template</label>
                                <select id="previewTheme" class="form-select" onchange="loadThemePreview()">
                                    <option value="classic_tech">Classic Tech</option>
                                    <option value="corporate">Corporate Professional</option>
                                    <option value="minimalist">Premium Minimalist</option>
                                </select>
                            </div>

                            <div class="theme-preview-devices">
                                <button type="button" class="btn btn-outline-primary active" id="desktopPreviewBtn" onclick="setPreviewDevice('desktop')">
                                    <i class="bi bi-display"></i> Desktop
                                </button>

                                <button type="button" class="btn btn-outline-primary" id="mobilePreviewBtn" onclick="setPreviewDevice('mobile')">
                                    <i class="bi bi-phone"></i> Mobile
                                </button>

                                <button type="button" class="btn btn-outline-secondary" onclick="loadThemePreview()">
                                    <i class="bi bi-arrow-clockwise"></i> Refresh
                                </button>
                            </div>
                        </div>

                        <div class="theme-preview-notice">
                            <i class="bi bi-info-circle"></i>
                            Previewing saved homepage content. The active website template will not be changed.
                        </div>

                        <div class="theme-preview-stage">
                            <iframe id="themePreviewFrame" title="Homepage theme preview" sandbox class="theme-preview-frame"></iframe>
                        </div>
                    </div>
                </div>
            </div>
    </main>
</div>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- jQuery UI -->
    <script src="https://code.jquery.com/ui/1.14.2/jquery-ui.min.js"></script>

    <!-- Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    window.addEventListener('beforeunload', function(event) {
        if(document.querySelector('.inline-modified, .inline-image-uploading')) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    var sectionTypeData = {

        hero: {
            name: 'Hero Banner',
            icon: 'bi-image',
            description:
                'Large introduction section with title, subtitle and call-to-action button.'
        },

        products: {
            name: 'Products Grid',
            icon: 'bi-grid',
            description:
                'Automatically displays products from the product database.'
        },

        categories: {
            name: 'Categories',
            icon: 'bi-tags',
            description:
                'Displays available product categories for visitors.'
        },

        banner: {
            name: 'Banner',
            icon: 'bi-card-image',
            description:
                'Displays a promotional or informational banner.'
        },

        featured: {
            name: 'Featured Products',
            icon: 'bi-star',
            description:
                'Manually choose specific products to highlight.'
        },

        custom_html: {
            name: 'Custom HTML',
            icon: 'bi-code-slash',
            description: 'Add your own custom HTML content to the page.'
        },

        services: {
            name: 'Services Showcase',
            icon: 'bi-tools',
            description: 'Display computer repair, technical support and other available services.'
        },

        benefits: {
            name: 'Why Choose Us',
            icon: 'bi-shield-check',
            description: 'Highlight business advantages, customer support and quality services.'
        },

        image_text: {
            name: 'Image & Text',
            icon: 'bi-layout-split',
            description: 'Combine an image with descriptive text and an optional call-to-action button.'
        },

        brands: {
            name: 'Brand Showcase',
            icon: 'bi-award',
            description: 'Display brand logos and introduce available technology brands.'
        },

        stores: {
            name: 'Store Showcase',
            icon: 'bi-shop',
            description: 'Automatically display active stores from Store Management.'
        },

        faq: {
            name: 'FAQ Section',
            icon: 'bi-question-circle',
            description: 'Display frequently asked questions in an expandable layout.'
        },

        cta: {
            name: 'Call to Action',
            icon: 'bi-megaphone',
            description: 'Encourage visitors to explore products, book services or contact the company.'
        }

    };


    $('#sectionTypeSelect').on('change', function() {

        var selectedType = $(this).val();

        var infoBox =
            $('#sectionTypeInfo');

        if (
            !selectedType ||
            !sectionTypeData[selectedType]
        ) {

            infoBox.addClass('d-none');

            return;
        }

        var data =
            sectionTypeData[selectedType];

        $('#sectionTypeName')
            .text(data.name);

        $('#sectionTypeDescription')
            .text(data.description);

        $('#sectionTypeIcon')
            .attr(
                'class',
                'bi ' + data.icon
            );

        infoBox.removeClass('d-none');

    });

    $(document).ready(function() {
        initializeInlineEditing();
        initializeInlineImages();
        /*
        |--------------------------------------------------------------------------
        | Sortable Sections
        |--------------------------------------------------------------------------
        */

        $("#sections-container").sortable({

            handle: '.drag-handle',
            axis: 'y',
            placeholder: 'section-placeholder',
            tolerance: 'pointer',

            update: function(event, ui) {

                var order = [];

                $('.section-item').each(function() {

                    order.push(
                        $(this).data('section-id')
                    );

                });

                $.ajax({

                    url: "{{ url('/superadmin/sections/reorder') }}",

                    method: 'POST',

                    data: {
                        _token: '{{ csrf_token() }}',
                        page_id: '{{ $page->page_id }}',
                        order: order
                    },

                    success: function(response) {

                        if(response.success) {

                            showToast(
                                'Sections reordered successfully!',
                                'success'
                            );

                        }

                    },

                    error: function() {

                        showToast(
                            'Error reordering sections',
                            'danger'
                        );

                    }

                });

            }

        });

    });


    /*
    |--------------------------------------------------------------------------
    | Edit Section
    |--------------------------------------------------------------------------
    */
    function initializeInlineEditing() {

        $('.section-item').each(function() {

            const card = $(this);
            const type = card.attr('data-section-type');
            const preview = card.find('.section-preview');

            if(card.attr('data-is-active') !== 'true') {
                return;
            }

            const makeEditable = function(element, field) {

                if(!element.length || element.hasClass('inline-editable')) {
                    return;
                }

                element
                    .attr('contenteditable', 'plaintext-only')
                    .attr('data-inline-field', field)
                    .attr('title', 'Click to edit text')
                    .addClass('inline-editable')
                    .data('original-value', element.text().trim());

                element.on('keydown', function(event) {

                    if(event.key === 'Enter') {
                        event.preventDefault();
                        this.blur();
                    }
                });

                element.on('drop', function(event) {
                    event.preventDefault();
                });

                element.on('click', function(event) {

                    if($(this).closest('summary').length) {
                        event.preventDefault();
                    }
                });

                element.on('input', function() {

                    const changed =
                        $(this).text().trim() !== $(this).data('original-value');

                    $(this).toggleClass('inline-modified', changed);

                    const hasChanges =
                        card.find('.inline-modified').length > 0;

                    card.find('.inline-save-btn')
                        .prop('disabled', !hasChanges);

                    card.find('.inline-edit-status')
                        .toggleClass('is-modified', hasChanges)
                        .text(hasChanges
                            ? 'Unsaved changes'
                            : 'Click text to edit'
                        );
                });
            };

            let selectors = {};

            if(type === 'hero') {
                selectors = {
                    title: '.section-hero h1',
                    subtitle: '.section-hero p',
                    button_text: '.section-hero a.btn'
                };

            } else if(['products', 'categories', 'featured'].includes(type)) {

                selectors = {
                    heading: 'h2'
                };
            }

            $.each(selectors, function(field, selector) {

                makeEditable(
                    preview.find(selector).first(),
                    field
                );
            });

            if([
                'services',
                'benefits',
                'image_text',
                'brands',
                'stores',
                'faq',
                'cta'
            ].includes(type)) {

                preview.find('[data-ws-section-field]').each(function() {

                    const element = $(this);

                    makeEditable(
                        element,
                        element.attr('data-ws-section-field')
                    );
                });
            }
        });

        $('#sections-container')
            .off('click.winsoftInlineLink', '.section-preview a')
            .on('click.winsoftInlineLink', '.section-preview a', function(event) {
                event.preventDefault();
            });
    }

    function initializeInlineImages() {
        $('.section-item').each(function() {
            const card = $(this);
            const type = card.attr('data-section-type');

            if(card.attr('data-is-active') !== 'true') {
                return;
            }

            const input = card.find('.inline-image-input');

            if(!input.length) {
                return;
            }

            if(type === 'hero') {
                const background = card.find('.section-preview .hero-banner').first();

                background.addClass('inline-image-target');

                background.on('click', function(event) {
                    if($(event.target).closest('.inline-editable, a, button, input').length) {
                        return;
                    }

                    if(!input.prop('disabled')) {
                        input[0].click();
                    }
                });
            }

            if(type === 'banner') {
                const image = card.find('.section-preview .section-banner img').first();

                image.addClass('inline-image-target');

                image.on('click', function(event) {
                    event.preventDefault();
                    event.stopPropagation();

                    if(!input.prop('disabled')) {
                        input[0].click();
                    }
                });
            }
        });
    }

    function openInlineImagePicker(button) {
        const card = $(button).closest('.section-item');
        const input = card.find('.inline-image-input');

        if(input.length && !input.prop('disabled')) {
            input[0].click();
        }
    }

    function uploadInlineImage(input) {
        const card = $(input).closest('.section-item');
        const sectionId = card.attr('data-section-id');
        const type = card.attr('data-section-type');
        const button = card.find('.inline-image-btn');
        const status = card.find('.inline-image-status');
        const file = input.files[0];

        if(!file) {
            return;
        }

        if(file.size > 2 * 1024 * 1024) {
            showToast('Image size must not exceed 2MB.', 'danger');
            input.value = '';
            return;
        }

        if(!confirm('Replace the current section image?')) {
            input.value = '';
            return;
        }

        const formData = new FormData();
        formData.append('image', file);

        button.prop('disabled', true);
        $(input).prop('disabled', true);

        card.addClass('inline-image-uploading');

        status
            .removeClass('text-danger text-success')
            .text('Uploading...');

        $.ajax({
            url: "{{ url('/superadmin/section') }}/" + sectionId + "/inline-image",
            method: 'POST',

            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },

            data: formData,
            processData: false,
            contentType: false,

            success: function(response) {
                if(response.success) {
                    if(type === 'hero') {

                        const carousel = card.find('.section-preview [data-ws-hero]').first();

                        const slides = carousel.find('.ws-hero-slide');

                        function replaceSlideImage(slide) {

                            let image = slide.find('img').first();

                            if(!image.length) {

                                image = $('<img>', {
                                    alt: '',
                                    draggable: 'false'
                                });

                                slide.append(image);
                            }

                            image.attr('src', response.image_url);
                        }

                        replaceSlideImage(slides.first());

                        if(Number(carousel.attr('data-count')) > 1) {

                            replaceSlideImage(slides.last());
                        }
                    }

                    if(type === 'banner') {
                        card.find('.section-preview .section-banner img')
                            .first()
                            .attr('src', response.image_url);
                    }

                    status
                        .addClass('text-success')
                        .text('Image saved');

                    showToast('Section image updated successfully!', 'success');
                }
            },

            error: function() {
                status
                    .addClass('text-danger')
                    .text('Upload failed');

                showToast('Unable to upload image. Please check the image format and size.', 'danger');
            },

            complete: function() {
                button.prop('disabled', false);
                $(input).prop('disabled', false);

                card.removeClass('inline-image-uploading');

                input.value = '';
            }
        });
    }

    function saveInlineSection(button) {
        const saveButton = $(button);
        const card = saveButton.closest('.section-item');
        const sectionId = card.attr('data-section-id');
        const fields = {};

        card.find('.inline-modified').each(function() {
            fields[$(this).attr('data-inline-field')] = $(this).text().trim();
        });

        if(!Object.keys(fields).length) {
            return;
        }

        saveButton.prop('disabled', true);

        card.find('.inline-editable').attr('contenteditable', 'false');

        card.find('.inline-edit-status').text('Saving...');

        $.ajax({
            url: "{{ url('/superadmin/section') }}/" + sectionId + "/inline",
            method: 'POST',
            contentType: 'application/json',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            data: JSON.stringify({
                fields: fields
            }),

            success: function(response) {
                if(response.success) {
                    $.each(response.fields, function(field, value) {
                        const element = card.find('[data-inline-field="' + field + '"]');

                        element.text(value)
                            .data('original-value', value)
                            .removeClass('inline-modified');

                        if(/^items\.[a-zA-Z0-9_-]+\.name$/.test(field)) {

                            const brandCard = element.closest('.ws-brand-card');
                            const brandMedia = brandCard.find('.ws-brand-media');

                            brandMedia.find('img').attr('alt', value);

                            brandMedia.find('span').text(value);

                            if(brandMedia.is('a')) {
                                brandMedia.attr('aria-label', value);
                            }
                        }

                        if(/^items\.[a-zA-Z0-9_-]+\.title$/.test(field)) {

                            element.closest('.ws-service-card')
                                .find('.ws-service-image')
                                .attr('alt', value);
                        }
                    });

                    if(response.fields.heading !== undefined) {
                        card.find('.section-title-area strong').text(response.fields.heading);
                    }

                    card.find('.inline-edit-status')
                        .removeClass('is-modified')
                        .text('Changes saved');

                    showToast('Section text saved successfully!', 'success');
                }
            },

            error: function() {
                card.find('.inline-edit-status')
                    .addClass('is-modified')
                    .text('Unable to save changes');

                showToast('Unable to save. Please check that the text is valid.', 'danger');
            },

            complete: function() {
                card.find('.inline-editable').attr('contenteditable', 'plaintext-only');

                saveButton.prop('disabled', card.find('.inline-modified').length === 0);
            }
        });
    }

    function initializeAdditionalSectionSettings(form) {

        const type = form.dataset.sectionType;
        const list = form.querySelector('[data-item-list]');
        const modal = document.getElementById('editModal');
        const errorBox = form.querySelector('[data-settings-error]');
        const storeOptions = form.querySelector('[data-store-options]');

        let saving = false;

        function showError(message) {
            errorBox.textContent = message;
            errorBox.classList.remove('d-none');
        }

        function clearError() {
            errorBox.textContent = '';
            errorBox.classList.add('d-none');
        }

        function rows() {
            return list ? Array.from(list.children) : [];
        }

        function updateRows() {

            if(!list) return;

            const items = rows();

            form.querySelector('[data-item-count]').textContent =
                items.length + ' / 12';

            form.querySelector('[data-add-item]').disabled =
                items.length >= 12;

            form.querySelector('[data-empty-items]').hidden =
                items.length !== 0;

            items.forEach((row, index) => {

                row.querySelector('[data-item-number]').textContent =
                    index + 1;

                row.querySelector('[data-item-action="up"]').disabled =
                    index === 0;

                row.querySelector('[data-item-action="down"]').disabled =
                    index === items.length - 1;
            });
        }

        function releasePreview(area) {

            if(area.dataset.objectUrl) {
                URL.revokeObjectURL(area.dataset.objectUrl);
                delete area.dataset.objectUrl;
            }
        }

        function updateImage(area) {

            releasePreview(area);

            const file = area.querySelector('[data-image-file]').files[0];
            const removed = area.querySelector('[data-remove-image]').checked;
            const preview = area.querySelector('[data-image-preview]');
            const placeholder = area.querySelector('[data-image-placeholder]');

            let url = removed ? '' : area.dataset.existingUrl;

            if(file && !removed) {

                url = URL.createObjectURL(file);

                area.dataset.objectUrl = url;
            }

            preview.hidden = !url;
            placeholder.hidden = !!url;

            if(url) {
                preview.src = url;
            } else {
                preview.removeAttribute('src');
            }

            area.querySelector('[data-image-status]').textContent =
                file
                    ? file.name
                    : (
                        removed
                            ? 'Image will be removed'
                            : 'JPG, PNG or WEBP · Max 2 MB'
                    );
        }

        function updateStores() {

            if(!storeOptions) return;

            const showAll =
                form.querySelector('[data-setting="show_all"]').checked;

            storeOptions.hidden = showAll;

            form.querySelector('[data-store-count]').textContent =
                form.querySelectorAll('[data-store-id]:checked').length +
                ' selected';
        }

        form.addEventListener('click', function(event) {

            const button = event.target.closest('button');

            if(!button || saving) return;

            if(button.hasAttribute('data-add-item')) {

                if(rows().length >= 12) return;

                const template =
                    form.querySelector('[data-item-template]');

                list.appendChild(
                    template.content.cloneNode(true)
                );

                updateRows();

                return;
            }

            const action = button.dataset.itemAction;

            if(!action) return;

            const row = button.closest('[data-item-row]');

            if(action === 'up' && row.previousElementSibling) {

                list.insertBefore(
                    row,
                    row.previousElementSibling
                );
            }

            if(action === 'down' && row.nextElementSibling) {

                list.insertBefore(
                    row.nextElementSibling,
                    row
                );
            }

            if(action === 'remove') {

                if(!confirm(
                    'Remove this item? Changes are saved only after Save Settings.'
                )) {
                    return;
                }

                row.querySelectorAll('[data-image-area]')
                    .forEach(releasePreview);

                row.remove();
            }

            updateRows();
        });

        form.addEventListener('change', function(event) {

            const field = event.target;

            if(field.matches('[data-image-file]')) {

                clearError();

                const area = field.closest('[data-image-area]');
                const file = field.files[0];

                if(file) {

                    const validType =
                        /\.(jpe?g|png|webp)$/i.test(file.name) &&
                        (
                            !file.type ||
                            ['image/jpeg', 'image/png', 'image/webp'].includes(file.type)
                        );

                    if(!validType || file.size > 2 * 1024 * 1024) {

                        field.value = '';

                        showError(
                            'Choose a JPG, PNG or WEBP image no larger than 2 MB.'
                        );

                    } else {

                        area.querySelector('[data-remove-image]')
                            .checked = false;
                    }
                }

                updateImage(area);
            }

            if(field.matches('[data-remove-image]')) {

                const area = field.closest('[data-image-area]');

                if(field.checked) {
                    area.querySelector('[data-image-file]').value = '';
                }

                updateImage(area);
            }

            if(field.matches('[data-setting="show_all"], [data-store-id]')) {
                updateStores();
            }
        });

        form.querySelector('[data-store-search]')
            ?.addEventListener('input', function() {

                const term = this.value.trim().toLowerCase();

                form.querySelectorAll('[data-store-row]').forEach(row => {

                    row.hidden =
                        !row.textContent.toLowerCase().includes(term);
                });
            });

        form.addEventListener('submit', async function(event) {

            event.preventDefault();

            if(saving) return;

            clearError();

            const settings = {};
            const body = new FormData();

            body.append(
                'revision',
                form.elements.revision.value
            );

            if(list) {

                settings.items = rows().map((row, index) => {

                    const item = {
                        id: row.dataset.itemId || null
                    };

                    row.querySelectorAll('[data-item-setting]')
                        .forEach(field => {

                            item[field.dataset.itemSetting] =
                                field.value.trim();
                        });

                    const imageArea =
                        row.querySelector('[data-image-area]');

                    if(imageArea) {

                        item.remove_image =
                            imageArea.querySelector('[data-remove-image]').checked;

                        const file =
                            imageArea.querySelector('[data-image-file]').files[0];

                        if(file) {
                            body.append(
                                'item_images[' + index + ']',
                                file
                            );
                        }
                    }

                    return item;
                });

            } else {

                form.querySelectorAll('[data-setting]')
                    .forEach(field => {

                        settings[field.dataset.setting] =
                            field.type === 'checkbox'
                                ? field.checked
                                : field.type === 'number'
                                    ? Number(field.value)
                                    : field.value.trim();
                    });

                if(type === 'stores') {

                    settings.store_ids =
                        settings.show_all
                            ? []
                            : Array.from(
                                form.querySelectorAll('[data-store-id]:checked')
                            ).map(field => Number(field.value));

                    if(settings.store_ids.length > 12) {
                        return showError('Choose up to 12 stores.');
                    }
                }

                const imageArea =
                    form.querySelector('[data-image-area]');

                if(imageArea) {

                    settings.remove_image =
                        imageArea.querySelector('[data-remove-image]').checked;

                    const file =
                        imageArea.querySelector('[data-image-file]').files[0];

                    if(file) {
                        body.append('image', file);
                    }
                }
            }

            body.append(
                'settings',
                JSON.stringify(settings)
            );

            saving = true;

            const controls = Array.from(
                form.querySelectorAll('input, select, button')
            );

            const priorDisabled =
                controls.map(control => control.disabled);

            controls.forEach(control => control.disabled = true);

            try {

                const response = await fetch(form.action, {

                    method: 'POST',

                    headers: {
                        'X-CSRF-TOKEN': form.elements._token.value,
                        'Accept': 'application/json'
                    },

                    credentials: 'same-origin',

                    body
                });

                const data =
                    await response.json().catch(() => ({}));

                if(!response.ok || !data.success) {

                    throw new Error(
                        data.errors
                            ? Object.values(data.errors).flat().join(' ')
                            : (data.message || 'Unable to save settings.')
                    );
                }

                location.reload();

            } catch(error) {

                showError(error.message);

                controls.forEach((control, index) => {
                    control.disabled = priorDisabled[index];
                });

                saving = false;
            }
        });

        function preventClose(event) {

            if(saving) {
                event.preventDefault();
            }
        }

        modal.addEventListener('hide.bs.modal', preventClose);

        modal.addEventListener('hidden.bs.modal', function() {

            form.querySelectorAll('[data-image-area]')
                .forEach(releasePreview);

            modal.removeEventListener('hide.bs.modal', preventClose);

        }, {once: true});

        updateRows();
        updateStores();
    }

    function initializeSectionSettings() {

        const additionalForm =
            document.getElementById('additionalSectionForm');

        if(additionalForm) {
            initializeAdditionalSectionSettings(additionalForm);
            return;
        }

        const form = document.getElementById('sectionForm');

        if(!form) return;

        const type = form.dataset.sectionType;
        const errorBox = form.querySelector('#sectionSettingsError');
        const saveButton = form.querySelector('.save-section-btn');
        const modalElement = document.getElementById('editModal');

        let saving = false;
        let currentImages = [];
        let slides = [];

        function showError(message) {
            errorBox.textContent = message;
            errorBox.classList.remove('d-none');
        }

        function clearError() {
            errorBox.textContent = '';
            errorBox.classList.add('d-none');
        }

        // Render Hero Carousel image list

        function renderSlides() {

            const list = form.querySelector('#heroSlides');
            const template = form.querySelector('#heroSlideTemplate');

            list.replaceChildren();

            slides.forEach((slide, index) => {

                const row =
                    template.content.firstElementChild.cloneNode(true);

                row.querySelector('img').src = slide.url;

                row.querySelector('[data-slide-label]').textContent =
                    'Slide ' + (index + 1);

                row.querySelector('[data-slide-description]').textContent =
                    slide.file
                        ? slide.file.name
                        : (index === 0 ? 'Primary image' : 'Existing image');

                const up = row.querySelector('[data-slide-action="up"]');
                const down = row.querySelector('[data-slide-action="down"]');
                const remove = row.querySelector('[data-slide-action="remove"]');

                up.disabled = index === 0;
                down.disabled = index === slides.length - 1;

                up.addEventListener('click', () => {

                    [slides[index - 1], slides[index]] =
                        [slides[index], slides[index - 1]];

                    renderSlides();
                });

                down.addEventListener('click', () => {

                    [slides[index + 1], slides[index]] =
                        [slides[index], slides[index + 1]];

                    renderSlides();
                });

                remove.addEventListener('click', () => {

                    if(slide.file) {
                        URL.revokeObjectURL(slide.url);
                    }

                    slides.splice(index, 1);

                    renderSlides();
                });

                list.appendChild(row);

            });

            form.querySelector('#heroSlideCount').textContent =
                slides.length + ' / 6';

            form.querySelector('#heroUploads').disabled =
                slides.length >= 6;

            saveButton.disabled = slides.length === 0;
        }

        // Initialize Hero image management

        if(type === 'hero') {

            const existing = Array.from(
                form.querySelectorAll('[data-existing-path]')
            );

            currentImages = existing.map(
                el => el.dataset.existingPath
            );

            slides = existing.map((el, index) => ({
                index,
                url: el.dataset.existingUrl,
                file: null
            }));

            const input = form.querySelector('#heroUploads');

            input.addEventListener('change', () => {

                clearError();

                const files = Array.from(input.files);

                if(slides.length + files.length > 6) {

                    showError(
                        'A carousel can contain a maximum of 6 images.'
                    );

                    input.value = '';

                    return;
                }

                if(files.some(file =>
                    file.size > 2 * 1024 * 1024 ||
                    !/\.(jpg|jpeg|png|webp)$/i.test(file.name)
                )) {

                    showError(
                        'Use JPG, JPEG, PNG or WEBP images up to 2 MB each.'
                    );

                    input.value = '';

                    return;
                }

                files.forEach(file => {
                    slides.push({
                        file,
                        url: URL.createObjectURL(file)
                    });
                });

                input.value = '';

                renderSlides();
            });

            renderSlides();
        }

        // Initialize Featured Products search

        if(type === 'featured') {

            const boxes = Array.from(
                form.querySelectorAll('[name="product_ids"]')
            );

            const search =
                form.querySelector('#featuredProductSearch');

            const updateCount = () => {

                const selected =
                    boxes.filter(box => box.checked).length;

                form.querySelector('#featuredSelectedCount').textContent =
                    selected + ' selected';

                saveButton.disabled = selected > 40;
            };

            boxes.forEach(box => {
                box.addEventListener('change', updateCount);
            });

            search.addEventListener('input', () => {

                const query =
                    search.value.trim().toLowerCase();

                let matches = 0;

                boxes.forEach(box => {

                    const row = box.closest('.se-product');

                    const visible =
                        row.textContent.toLowerCase().includes(query);

                    row.classList.toggle('d-none', !visible);

                    if(visible) matches++;
                });

                form.querySelector('#featuredSearchEmpty')
                    .classList.toggle('d-none', matches > 0 || !query);
            });

            updateCount();
        }

        // Prevent closing the modal while saving

        function preventClose(event) {
            if(saving) event.preventDefault();
        }

        modalElement.addEventListener('hide.bs.modal', preventClose);

        modalElement.addEventListener('hidden.bs.modal', () => {

            slides.forEach(slide => {
                if(slide.file) {
                    URL.revokeObjectURL(slide.url);
                }
            });

            modalElement.removeEventListener(
                'hide.bs.modal',
                preventClose
            );

        }, {once: true});

        // Submit Section Settings

        form.addEventListener('submit', async event => {

            event.preventDefault();

            if(saving) return;

            clearError();

            const headers = {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value
            };

            let body;

            if(type === 'hero') {

                if(slides.length < 1 || slides.length > 6) {
                    return showError('Choose 1 to 6 images.');
                }

                body = new FormData();

                currentImages.forEach(path => {
                    body.append('current_images[]', path);
                });

                let uploadIndex = 0;

                slides.forEach(slide => {

                    if(slide.file) {

                        body.append('uploads[]', slide.file);

                        body.append(
                            'slides[]',
                            'upload:' + uploadIndex++
                        );

                    } else {

                        body.append(
                            'slides[]',
                            'existing:' + slide.index
                        );
                    }
                });

                body.append(
                    'button_url',
                    form.elements.button_url.value
                );

                body.append(
                    'autoplay',
                    form.elements.autoplay.checked ? '1' : '0'
                );

                body.append(
                    'interval',
                    String(
                        Math.round(
                            Number(form.elements.interval_seconds.value) * 1000
                        )
                    )
                );

            } else {

                const content = {};

                form.querySelectorAll('[data-setting]').forEach(field => {

                    content[field.dataset.setting] = field.value;

                });

                if(type === 'featured') {

                    content.product_ids = Array.from(
                        form.querySelectorAll('[name="product_ids"]:checked')
                    ).map(box => box.value);

                    if(content.product_ids.length > 40) {
                        return showError('Choose up to 40 products.');
                    }
                }

                headers['Content-Type'] = 'application/json';

                body = JSON.stringify({content});
            }

            saving = true;

            const controls = Array.from(
                form.querySelectorAll('input, textarea, button, select')
            );

            const priorDisabled =
                controls.map(control => control.disabled);

            controls.forEach(control => control.disabled = true);

            try {

                const response = await fetch(form.action, {
                    method: 'POST',
                    headers,
                    body,
                    credentials: 'same-origin'
                });

                const data =
                    await response.json().catch(() => ({}));

                if(!response.ok || !data.success) {

                    const message = data.errors
                        ? Object.values(data.errors).flat().join(' ')
                        : (data.message || 'Unable to save settings. Please try again.');

                    throw new Error(message);
                }

                location.reload();

            } catch(error) {

                showError(error.message);

                controls.forEach((control, index) => {
                    control.disabled = priorDisabled[index];
                });

                saving = false;
            }
        });
    }

    function editSection(sectionId) {

        if(document.querySelector('.inline-modified, .inline-image-uploading')) {

            showToast(
                'Please save your existing changes before editing section settings.',
                'danger'
            );

            return;
        }

        $.ajax({

            url: '/superadmin/section/' + sectionId + '/edit',

            method: 'GET',

            success: function(response) {

                $('#editModalBody').html(response);

                initializeSectionSettings();

                var modal = bootstrap.Modal.getOrCreateInstance(
                    document.getElementById('editModal')
                );

                modal.show();
            },

            error: function() {

                showToast(
                    'Error loading section editor',
                    'danger'
                );
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Section
    |--------------------------------------------------------------------------
    */

    function deleteSection(sectionId) {

        if (
            !confirm(
                'Are you sure you want to delete this section?'
            )
        ) {
            return;
        }

        $.ajax({

            url: '/superadmin/section/' + sectionId + '/delete',

            method: 'DELETE',

            data: {
                _token: '{{ csrf_token() }}'
            },

            success: function(response) {

                if(response.success) {
                    location.reload();
                }

            },

            error: function() {

                showToast(
                    'Error deleting section',
                    'danger'
                );

            }

        });

    }


    /*
    |--------------------------------------------------------------------------
    | Toggle Section
    |--------------------------------------------------------------------------
    */

    function toggleSection(sectionId) {

        $.ajax({

            url: '/superadmin/section/' + sectionId + '/toggle',

            method: 'POST',

            data: {
                _token: '{{ csrf_token() }}'
            },

            success: function(response) {

                if(response.success) {
                    location.reload();
                }

            },

            error: function() {

                showToast(
                    'Error toggling section',
                    'danger'
                );

            }

        });

    }

    /*
    |--------------------------------------------------------------------------
    | Preview Page
    |--------------------------------------------------------------------------
    */
    function previewPage() {

        var previewContent = '';

        $('.section-item').each(function() {

            var isActive =
                $(this).data('is-active');

            if (
                isActive === true ||
                isActive === 'true'
            ) {

                const previewClone = $(this).find('.section-preview').clone();

                previewClone.find('[data-ws-hero-asset]').remove();

                previewClone.find('.ws-extra-empty').each(function() {
                    $(this).closest('.ws-extra').remove();
                });

                previewClone.find('.ws-extra-placeholder').remove();

                previewClone.find('.ws-faq-item').removeAttr('open');

                previewClone.find('[contenteditable]')
                    .removeAttr('contenteditable')
                    .removeAttr('data-inline-field')
                    .removeAttr('title')
                    .removeClass('inline-editable inline-modified');
                
                previewClone.find('.inline-image-target')
                    .removeClass('inline-image-target');

                previewContent += previewClone.html();

            }

        });

        if (previewContent === '') {

            previewContent =
                '<div class="alert alert-warning">' +
                'No active sections to preview.' +
                '</div>';

        }

        $('#previewModalBody').html(
            previewContent
        );

        var modal =
            new bootstrap.Modal(
                document.getElementById('previewModal')
            );

        modal.show();

    }

    function openThemePreview() {
        setPreviewDevice('desktop');

        loadThemePreview();

        bootstrap.Modal.getOrCreateInstance(
            document.getElementById('themePreviewModal')
        ).show();
    }

    function loadThemePreview() {
        const theme = document.getElementById('previewTheme').value;

        const allowedThemes = [
            'classic_tech',
            'corporate',
            'minimalist'
        ];

        if(!allowedThemes.includes(theme)) {
            return;
        }

        const baseUrl = "{{ url('/superadmin/pageBuilder/'.$page->page_id.'/preview') }}";

        document.getElementById('themePreviewFrame').src =
            baseUrl + '/' + theme + '?t=' + Date.now();
    }

    function setPreviewDevice(device) {
        const frame = document.getElementById('themePreviewFrame');

        frame.classList.toggle('mobile-preview', device === 'mobile');

        document.getElementById('desktopPreviewBtn')
            .classList.toggle('active', device === 'desktop');

        document.getElementById('mobilePreviewBtn')
            .classList.toggle('active', device === 'mobile');
    }

    /*
    |--------------------------------------------------------------------------
    | Toast Message
    |--------------------------------------------------------------------------
    */

    function showToast(message, type) {
        const alert = $('<div>', {
            class: 'alert ' + (type === 'success' ? 'alert-success' : 'alert-danger') + ' alert-dismissible fade show',
            role: 'alert'
        });
        alert.append($('<span>').text(message));
        alert.append($('<button>', {type: 'button', class: 'btn-close', 'data-bs-dismiss': 'alert', 'aria-label': 'Close'}));
        $('#pbNotifications').prepend(alert);
        setTimeout(function() {
            if(alert[0].isConnected) bootstrap.Alert.getOrCreateInstance(alert[0]).close();
        }, 5000);
    }
    </script>
