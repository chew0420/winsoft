<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Winsoft Solutions</title>
    <link href="{{ $versionedAsset('css/superadmin.css') }}" rel="stylesheet"/>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
<main class="main-content pm-page">
    @if(session()->has('error'))
        <div class="alert alert-danger">{{ session()->get('error') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please check the following information:</strong>
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="pm-breadcrumb">
        <a href="{{ url('/superadminHomePage') }}">Dashboard</a>
        <i class="bi bi-chevron-right"></i>
        <a href="{{ url('/superadmin/productList') }}">Product Management</a>
        <i class="bi bi-chevron-right"></i>
        <span>Edit Product</span>
    </div>

    <section class="pm-banner">
        <div>
            <span class="pm-eyebrow">PRODUCT MANAGEMENT</span>
            <h1>Edit Product</h1>
            <p>Update product #{{ $product->product_id }} information, inventory and availability.</p>
        </div>
        <i class="bi bi-pencil-square pm-banner-icon"></i>
    </section>

    @php

        $oldScalar = static function(
            $key,
            $default = ''
        ) {

            $value = old($key, $default);

            return (
                is_scalar($value) ||
                $value === null
            ) ? $value : $default;

        };

    @endphp

    <form method="post" action="{{ url('/superadmin/productList/update/'.$product->product_id) }}" enctype="multipart/form-data">
        @csrf

        <div class="pm-form-layout">
            <div class="pm-form-main">
                <section class="pm-card">
                    <div class="pm-card-header">
                        <div>
                            <h2><i class="bi bi-info-circle"></i> Product Information</h2>
                            <p>Enter the basic details of your product.</p>
                        </div>
                    </div>

                    <div class="pm-card-body pm-form-grid">
                        <div class="pm-form-group pm-full-width">
                            <label for="productName">Product Name <span>*</span></label>
                            <input type="text" name="name" id="productName" class="form-control" value="{{ $oldScalar('name', $product->name) }}" maxlength="200" required>
                        </div>

                        <div class="pm-form-group pm-full-width">
                            <label for="productCategory">Category</label>
                            <select name="category_id" id="productCategory" class="form-select">
                                <option value="">Uncategorized</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->category_id }}" @selected((string)$oldScalar('category_id', $product->category_id) === (string)$category->category_id)>
                                        {{ $category->name }}{{ $category->status === 'inactive' ? ' (Inactive)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="pm-form-group pm-full-width">
                            <label for="productDescription">Product Description <span>*</span></label>
                            <textarea name="description" id="productDescription" class="form-control" maxlength="10000" rows="7" required>{{ $oldScalar('description', $product->description) }}</textarea>
                        </div>
                    </div>
                </section>

                <section class="pm-card">
                    <div class="pm-card-header">
                        <div>
                            <h2><i class="bi bi-cash-stack"></i> Pricing & Inventory</h2>
                            <p>Set the selling price and available stock quantity.</p>
                        </div>
                    </div>

                    <div class="pm-card-body pm-form-grid">
                        <div class="pm-form-group pm-full-width">
                            <label for="productPrice">Selling Price <span>*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">RM</span>
                                <input type="number" name="price" id="productPrice" class="form-control" value="{{ $oldScalar('price', $product->price) }}" min="0" max="99999999.99" step="0.01" required>
                            </div>
                        </div>

                        <div class="pm-form-group">
                            <label for="productStock">Stock Quantity <span>*</span></label>
                            <input type="number" name="stock_quantity" id="productStock" class="form-control" value="{{ $oldScalar('stock_quantity', $product->stock_quantity) }}" min="0" max="1000000" step="1" required>
                            <small>Current number of available units.</small>
                        </div>

                        <div class="pm-form-group">
                            <label for="productMinStock">Minimum Stock Level <span>*</span></label>
                            <input type="number" name="min_stock_level" id="productMinStock" class="form-control" value="{{ $oldScalar('min_stock_level', $product->min_stock_level) }}" min="0" max="1000000" step="1" required>
                            <small>Dashboard alerts will use this threshold.</small>
                        </div>

                        <div class="pm-stock-preview pm-full-width" id="productStockPreview">
                            <i class="bi bi-info-circle"></i>
                            <span id="productStockMessage"></span>
                        </div>
                    </div>
                </section>

                <section class="pm-card">
                    <div class="pm-card-header">
                        <div>
                            <h2><i class="bi bi-eye"></i> Product Availability</h2>
                            <p>Control the product's publication status.</p>
                        </div>
                    </div>

                    <div class="pm-card-body">
                        <div class="pm-form-group">
                            <label for="productStatus">Product Status <span>*</span></label>
                            <select name="status" id="productStatus" class="form-select" required>
                                <option value="active" @selected($oldScalar('status', $product->status) === 'active')>Active</option>
                                <option value="inactive" @selected($oldScalar('status', $product->status) === 'inactive')>Inactive</option>
                            </select>
                            <small>Inactive products remain in your inventory records.</small>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="pm-form-sidebar">
                <section class="pm-card">
                    <div class="pm-card-header">
                        <div>
                            <h2>Product Image</h2>
                            <p>Upload a clear image of the product.</p>
                        </div>
                    </div>

                    <div class="pm-card-body">
                        @php
                            $hasProductImage = $product->image && is_file(public_path($product->image));
                        @endphp

                        <label for="productImage" class="pm-upload-area">
                            <img id="productImagePreview" alt="{{ $product->name }}" @if($hasProductImage) src="{{ asset($product->image) }}" @else hidden @endif>

                            <div id="productImagePlaceholder" @if($hasProductImage) hidden @endif>
                                <i class="bi bi-cloud-arrow-up"></i>
                                <strong>Click to upload image</strong>
                                <span>JPG, PNG, WEBP or GIF</span>
                                <small>Maximum file size: 2MB</small>
                            </div>
                        </label>

                        <input type="file" name="image" id="productImage" class="form-control mt-3" accept="image/jpeg,image/png,image/webp,image/gif">

                        <small class="pm-image-message" id="productImageMessage">Leave unchanged to keep the current product image.</small>
                    </div>
                </section>

                <section class="pm-card">
                    <div class="pm-card-header">
                        <div>
                            <h2>Product Preview</h2>
                            <p>Basic catalogue information.</p>
                        </div>
                    </div>

                    <div class="pm-card-body">
                        <div class="pm-preview-details">
                            <span id="previewCategory">Uncategorized</span>
                            <h3 id="previewName">New Product</h3>
                            <strong id="previewPrice">RM 0.00</strong>
                            <div class="pm-preview-footer">
                                <span id="previewStock">0 units</span>
                                <span id="previewStatus" class="pm-status pm-green">Active</span>
                            </div>
                        </div>
                    </div>
                </section>
            </aside>
        </div>

        <div class="pm-form-footer">
            <a href="{{ url('/superadmin/productList') }}" class="pm-outline-btn"><i class="bi bi-arrow-left"></i> Cancel</a>
            <button type="submit" class="pm-primary-btn"><i class="bi bi-check2"></i> Save Changes</button>
        </div>
    </form>
</main>

<script>
    (function() {
        const name = document.getElementById('productName');
        const category = document.getElementById('productCategory');
        const price = document.getElementById('productPrice');
        const stock = document.getElementById('productStock');
        const minStock = document.getElementById('productMinStock');
        const status = document.getElementById('productStatus');
        const imageInput = document.getElementById('productImage');
        const imagePreview = document.getElementById('productImagePreview');
        const imagePlaceholder = document.getElementById('productImagePlaceholder');
        const imageMessage = document.getElementById('productImageMessage');

        let previewUrl = null;
        const originalImage = imagePreview.getAttribute('src');

        function updatePreview() {
            const quantity = Number(stock.value) || 0;
            const minimum = Number(minStock.value) || 0;
            const isActive = status.value === 'active';

            document.getElementById('previewName').textContent = name.value.trim() || 'New Product';
            document.getElementById('previewCategory').textContent = category.selectedOptions[0]?.textContent.trim() || 'Uncategorized';
            document.getElementById('previewPrice').textContent = 'RM ' + (Number(price.value) || 0).toLocaleString('en-MY', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            document.getElementById('previewStock').textContent = quantity + ' units';

            const statusBadge = document.getElementById('previewStatus');
            statusBadge.textContent = isActive ? 'Active' : 'Inactive';
            statusBadge.className = 'pm-status ' + (isActive ? 'pm-green' : 'pm-dark');

            const stockPreview = document.getElementById('productStockPreview');
            const stockMessage = document.getElementById('productStockMessage');

            if(quantity <= 0) {
                stockPreview.className = 'pm-stock-preview pm-full-width pm-red';
                stockMessage.textContent = 'This product is currently out of stock.';
            } else if(quantity <= minimum) {
                stockPreview.className = 'pm-stock-preview pm-full-width pm-orange';
                stockMessage.textContent = 'Stock quantity is at or below the minimum stock level.';
            } else {
                stockPreview.className = 'pm-stock-preview pm-full-width pm-green';
                stockMessage.textContent = 'Stock quantity is above the minimum stock level.';
            }
        }

        function restoreImage() {
            if(previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }

            if(originalImage) {
                imagePreview.src = originalImage;
                imagePreview.hidden = false;
                imagePlaceholder.hidden = true;
            } else {
                imagePreview.removeAttribute('src');
                imagePreview.hidden = true;
                imagePlaceholder.hidden = false;
            }
        }

        imageInput.addEventListener('change', function() {
            const file = this.files[0];

            restoreImage();
            imageMessage.style.color = '#64748b';

            if(!file) {
                imageMessage.textContent = 'No new image selected.';
                return;
            }

            if(!['image/jpeg', 'image/png', 'image/webp', 'image/gif'].includes(file.type)) {
                this.value = '';
                imageMessage.textContent = 'Please select a valid image file.';
                imageMessage.style.color = '#dc2626';
                return;
            }

            if(file.size > 2 * 1024 * 1024) {
                this.value = '';
                imageMessage.textContent = 'Image size must be less than 2MB.';
                imageMessage.style.color = '#dc2626';
                return;
            }

            previewUrl = URL.createObjectURL(file);
            imagePreview.src = previewUrl;
            imagePreview.hidden = false;
            imagePlaceholder.hidden = true;
            imageMessage.textContent = file.name;
            imageMessage.style.color = '#15803d';
        });

        [name, category, price, stock, minStock, status].forEach(field => {
            field.addEventListener('input', updatePreview);
            field.addEventListener('change', updatePreview);
        });

        updatePreview();
    })();
</script>
</body>
</html>