@php
    $imagePath = is_string($imagePath ?? null) ? $imagePath : '';
    $imageUrl = str_starts_with($imagePath, 'img/') && !in_array('..', explode('/', $imagePath), true) && is_file(public_path($imagePath)) ? asset($imagePath) : '';
@endphp
<div class="ase-image-area" data-image-area data-existing-url="{{ $imageUrl }}">
    <div class="ase-image-preview">
        <img data-image-preview alt="Image preview" @if($imageUrl) src="{{ $imageUrl }}" @else hidden @endif>
        <span data-image-placeholder @if($imageUrl) hidden @endif><i class="bi bi-image"></i> No image</span>
    </div>
    <div class="ase-image-controls">
        <label class="ase-field">
            <span>{{ $imageLabel ?? 'Image' }}</span>
            <input type="file" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" data-image-file>
        </label>
        <small class="ase-help" data-image-status>JPG, PNG or WEBP · Max 2 MB</small>
        <label class="ase-check"><input type="checkbox" class="form-check-input" data-remove-image> Remove image</label>
    </div>
</div>
