@php
    $itemId = $item['id'] ?? '';
    $itemName = match($type) {
        'services' => $item['title'] ?? 'New Service',
        'benefits' => $item['title'] ?? 'New Benefit',
        'brands' => $item['name'] ?? 'New Brand',
        'faq' => $item['question'] ?? 'New Question',
        default => 'Item',
    };
    $icons = [
        'box' => 'Products', 'headset' => 'Support', 'shield' => 'Security',
        'chat' => 'Customer Service', 'truck' => 'Delivery', 'tools' => 'Repair',
        'check' => 'Quality', 'clock' => 'Time',
    ];
@endphp
<article class="ase-item" data-item-row data-item-id="{{ $itemId }}">
    <div class="ase-item-head">
        <span class="ase-number" data-item-number></span>
        <div class="ase-item-name">
            <strong>{{ $itemName }}</strong>
            @if($type === 'faq' && !empty($item['answer']))
                <small>{{ $item['answer'] }}</small>
            @endif
            @if(!$itemId)<small>New item · edit its text after saving.</small>@endif
        </div>
        <div class="ase-item-actions">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-item-action="up" title="Move up" aria-label="Move up"><i class="bi bi-arrow-up"></i></button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-item-action="down" title="Move down" aria-label="Move down"><i class="bi bi-arrow-down"></i></button>
            <button type="button" class="btn btn-sm btn-outline-danger" data-item-action="remove" title="Remove item" aria-label="Remove item"><i class="bi bi-trash"></i></button>
        </div>
    </div>
    @if(in_array($type, ['services', 'brands'], true))
        @include('superadmin.pageBuilder.partials.additional_section_image', [
            'imagePath' => $item['image'] ?? null,
            'imageLabel' => $type === 'brands' ? 'Brand logo' : 'Service image'
        ])
        @if($type === 'services')
            <label class="ase-field"><span>Button URL</span><input data-item-setting="button_url" type="text" class="form-control" value="{{ $item['button_url'] ?? '/service' }}" maxlength="500" required></label>
        @else
            <label class="ase-field"><span>Brand URL (optional)</span><input data-item-setting="link" type="text" class="form-control" value="{{ $item['link'] ?? '' }}" maxlength="500" placeholder="https://"></label>
        @endif
    @elseif($type === 'benefits')
        <label class="ase-field"><span>Icon</span>
            <select class="form-select" data-item-setting="icon">
                @foreach($icons as $key => $label)
                    <option value="{{ $key }}" @selected(($item['icon'] ?? 'check') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    @endif
</article>
