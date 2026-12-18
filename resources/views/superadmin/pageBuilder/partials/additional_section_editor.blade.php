@php
    $type = $section->section_type;
    $content = array_replace(\App\Models\tbl_page_section::additionalSectionDefaults($type), $section->content ?? []);
    $config = [
        'services' => ['bi-tools', 'Service', 'Manage service cards, images and destination links.'],
        'benefits' => ['bi-shield-check', 'Benefit', 'Manage benefit cards and their icons.'],
        'image_text' => ['bi-layout-split', 'Image & Text', 'Manage the image, layout and destination link.'],
        'brands' => ['bi-award', 'Brand', 'Manage brand logos and destination links.'],
        'stores' => ['bi-shop', 'Store', 'Choose which active stores to display.'],
        'faq' => ['bi-question-circle', 'FAQ', 'Add, remove and reorder questions.'],
        'cta' => ['bi-megaphone', 'Call to Action', 'Manage the image, background style and destination links.'],
    ];
    [$icon, $itemLabel, $description] = $config[$type];
    $heading = \App\Models\tbl_page_section::additionalSectionTypes()[$type];
    $isList = in_array($type, ['services','benefits','brands','faq'], true);
    $items = $content['items'] ?? [];
@endphp
<style>
#editModal .ase-form { color:#334155; font-size:14px; }
#editModal .ase-header { display:flex; gap:12px; align-items:center; padding:0 0 16px; margin:0 0 16px; border-bottom:1px solid #e2e8f0; }
#editModal .ase-icon { width:44px; height:44px; flex:0 0 44px; display:grid; place-items:center; font-size:20px; border-radius:10px; background:#eff6ff; color:#2563eb; }
#editModal .ase-header h6 { margin:0 0 4px; font-weight:700; color:#1f2937; }
#editModal .ase-header p { margin:0; color:#64748b; font-size:12px; }
#editModal .ase-panel { border:1px solid #e2e8f0; border-radius:10px; padding:16px; margin-bottom:16px; background:#fff; }
#editModal .ase-panel-head { display:flex; justify-content:space-between; gap:10px; align-items:center; margin-bottom:12px; flex-wrap:wrap; }
#editModal .ase-panel-head h6 { margin:0; font-size:14px; font-weight:700; }
#editModal .ase-panel-tools { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
#editModal .ase-count { border-radius:6px; padding:4px 8px; background:#f1f5f9; color:#475569; font-size:12px; }
#editModal .ase-list { display:grid; gap:10px; }
#editModal .ase-item { border:1px solid #e2e8f0; padding:13px; border-radius:8px; background:#f8fafc; min-width:0; }
#editModal .ase-item-head { display:flex; gap:10px; align-items:flex-start; }
#editModal .ase-number { flex:0 0 26px; height:26px; display:grid; place-items:center; border-radius:6px; background:#e7eef7; color:#334155; font-size:12px; font-weight:700; }
#editModal .ase-item-name { min-width:0; flex:1; overflow-wrap:anywhere; }
#editModal .ase-item-name strong { display:block; font-size:13px; line-height:1.4; }
#editModal .ase-item-name small { display:block; font-size:12px; color:#64748b; line-height:1.45; margin-top:3px; }
#editModal .ase-item-actions { display:flex; gap:5px; flex-wrap:wrap; }
#editModal .ase-item-actions button { width:32px; height:32px; padding:0; }
#editModal .ase-field { display:block; margin-top:12px; color:#334155; font-size:13px; font-weight:600; }
#editModal .ase-field > span { display:block; margin-bottom:5px; }
#editModal .ase-field input,#editModal .ase-field select { font-size:13px; font-weight:400; }
#editModal .ase-image-area { display:flex; align-items:flex-start; gap:13px; padding:12px; margin-top:12px; border:1px dashed #cbd5e1; border-radius:8px; background:#fff; }
#editModal .ase-image-preview { height:94px; width:114px; flex:0 0 114px; background:#f1f5f9; border:1px solid #e2e8f0; border-radius:6px; display:grid; place-items:center; overflow:hidden; }
#editModal .ase-image-preview img { width:100%; height:100%; object-fit:contain; }
#editModal .ase-image-preview span { display:grid; justify-items:center; gap:4px; font-size:11px; color:#64748b; }
#editModal .ase-image-preview i { font-size:20px; }
#editModal .ase-image-controls { flex:1; min-width:0; }
#editModal .ase-image-controls .ase-field { margin-top:0; }
#editModal .ase-help { display:block; color:#64748b; font-size:12px; font-weight:400; margin-top:5px; overflow-wrap:anywhere; }
#editModal .ase-check { display:flex; align-items:center; gap:8px; font-size:13px; margin:10px 0 0; cursor:pointer; }
#editModal .ase-check input { margin:0; flex-shrink:0; }
#editModal .ase-note { padding:10px 12px; background:#eff6ff; color:#475569; border-radius:7px; font-size:12px; margin:0 0 16px; line-height:1.5; }
#editModal .ase-empty { text-align:center; padding:20px 10px; color:#64748b; font-size:13px; border:1px dashed #cbd5e1; border-radius:8px; }
#editModal .ase-actions { border-top:1px solid #e2e8f0; padding-top:15px; display:flex; justify-content:flex-end; gap:8px; flex-wrap:wrap; }
#editModal .ase-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
#editModal .ase-store-list { max-height:290px; overflow:auto; border:1px solid #e2e8f0; border-radius:8px; margin-top:10px; }
#editModal .ase-store { display:flex; gap:10px; align-items:center; padding:11px 12px; margin:0; border-bottom:1px solid #e2e8f0; cursor:pointer; }
#editModal .ase-store:last-child { border-bottom:0; }
#editModal .ase-store strong { display:block; font-size:13px; overflow-wrap:anywhere; }
#editModal .ase-store small { display:block; color:#64748b; font-size:12px; }
#editModal .ase-form [hidden] { display:none !important; }
@media(max-width:540px) {
    #editModal .ase-grid { grid-template-columns:1fr; gap:0; }
    #editModal .ase-image-area { flex-wrap:wrap; }
    #editModal .ase-image-controls { flex:1 0 100%; }
    #editModal .ase-item-head { flex-wrap:wrap; }
    #editModal .ase-item-actions { margin-left:auto; }
}
</style>
<form id="additionalSectionForm" class="ase-form" data-section-type="{{ $type }}" action="{{ route('superadmin.updateAdditionalSettings', $section->section_id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="revision" value="{{ $section->additionalSettingsRevision() }}">
    <header class="ase-header">
        <div class="ase-icon"><i class="bi {{ $icon }}"></i></div>
        <div><h6>{{ $heading }} Settings</h6><p>{{ $description }}</p></div>
    </header>
    <div class="alert alert-danger d-none" data-settings-error role="alert"></div>
    <p class="ase-note"><i class="bi bi-info-circle"></i> Click text directly in the Homepage Builder to edit it. Use this panel to manage settings.</p>
    @if($isList)
        <section class="ase-panel">
            <div class="ase-panel-head"><h6>{{ $itemLabel }} Items</h6><div class="ase-panel-tools"><span class="ase-count" data-item-count>0 / 12</span><button class="btn btn-primary btn-sm" type="button" data-add-item><i class="bi bi-plus-lg"></i> Add {{ $itemLabel }}</button></div></div>
            <div class="ase-list" data-item-list>
                @foreach($items as $item)
                    @include('superadmin.pageBuilder.partials.additional_section_item', ['item'=>$item, 'type'=>$type])
                @endforeach
            </div>
            <div class="ase-empty" data-empty-items hidden>No items yet. Add one to get started.</div>
            <template data-item-template>
                @include('superadmin.pageBuilder.partials.additional_section_item', ['item'=>[], 'type'=>$type])
            </template>
            <small class="ase-help">Up to 12 items. Use the arrows to change their display order.</small>
        </section>
    @elseif(in_array($type, ['image_text','cta'], true))
        <section class="ase-panel">
            <div class="ase-panel-head"><h6>{{ $type === 'cta' ? 'Promotional Image' : 'Section Image' }}</h6></div>
            @include('superadmin.pageBuilder.partials.additional_section_image', ['imagePath'=>$content['image'] ?? null, 'imageLabel'=>'Upload image'])
            @if($type === 'image_text')
                <label class="ase-field"><span>Image alternative text</span><input class="form-control" data-setting="image_alt" maxlength="255" value="{{ $content['image_alt'] ?? '' }}"></label>
                <label class="ase-field"><span>Image position</span><select class="form-select" data-setting="image_position"><option value="left" @selected(($content['image_position'] ?? 'left') === 'left')>Left — image first</option><option value="right" @selected(($content['image_position'] ?? 'left') === 'right')>Right — text first</option></select></label>
            @else
                <label class="ase-field"><span>Background style</span><select class="form-select" data-setting="background_style"><option value="primary" @selected(($content['background_style'] ?? 'primary') === 'primary')>Primary theme colour</option><option value="dark" @selected(($content['background_style'] ?? '') === 'dark')>Dark</option><option value="light" @selected(($content['background_style'] ?? '') === 'light')>Light</option></select></label>
            @endif
        </section>
        <section class="ase-panel">
            <div class="ase-panel-head"><h6>Button Links</h6></div>
            <label class="ase-field"><span>{{ $type === 'cta' ? 'Primary button URL' : 'Button URL' }}</span><input type="text" class="form-control" data-setting="button_url" maxlength="500" required value="{{ $content['button_url'] ?? '/shop' }}"></label>
            @if($type === 'cta')
                <label class="ase-field"><span>Secondary button URL</span><input type="text" class="form-control" data-setting="secondary_button_url" maxlength="500" required value="{{ $content['secondary_button_url'] ?? '/contactUs' }}"></label>
            @endif
        </section>
    @elseif($type === 'stores')
        <section class="ase-panel">
            <div class="ase-panel-head"><h6>Display Settings</h6></div>
            <label class="ase-field"><span>Maximum stores displayed</span><input type="number" class="form-control" data-setting="limit" min="1" max="12" step="1" required value="{{ $content['limit'] ?? 3 }}"></label>
            <label class="ase-check"><input type="checkbox" class="form-check-input" data-setting="show_all" @checked($content['show_all'] ?? true)> Show all active stores</label>
            <div data-store-options>
                <label class="ase-field"><span>Search stores</span><input class="form-control" type="search" data-store-search placeholder="Search active stores..."></label>
                <div class="ase-store-list">
                    @forelse($stores as $store)
                        <label class="ase-store" data-store-row>
                            <input type="checkbox" class="form-check-input" data-store-id value="{{ $store->store_id }}" @checked(in_array($store->store_id, $content['store_ids'] ?? []))>
                            <span><strong>{{ $store->store_name }}</strong><small>{{ $store->city }}, {{ $store->state }}</small></span>
                        </label>
                    @empty
                        <div class="p-3 text-muted small">No active stores available.</div>
                    @endforelse
                </div>
                <small class="ase-help" data-store-count>0 selected</small>
            </div>
            <small class="ase-help">Store details, images and availability are managed in Store Management.</small>
        </section>
    @endif
    <div class="ase-actions">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" data-save-settings><i class="bi bi-check-lg"></i> Save Settings</button>
    </div>
</form>
