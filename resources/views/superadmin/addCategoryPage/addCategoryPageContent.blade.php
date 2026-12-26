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
<main class="main-content pm-page cg-page">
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
        <a href="{{ url('/superadmin/categoryList') }}">Category Management</a>
        <i class="bi bi-chevron-right"></i>
        <span>Add Category</span>
    </div>

    <section class="pm-banner">
        <div>
            <span class="pm-eyebrow">CATEGORY MANAGEMENT</span>
            <h1>Add New Category</h1>
            <p>Create a category to organize your product catalogue.</p>
        </div>
        <i class="bi bi-grid pm-banner-icon"></i>
    </section>

    <form method="post" action="{{ url('/superadmin/categoryList/store') }}">
        @csrf

        <div class="cg-form-layout">
            <section class="pm-card">
                <div class="pm-card-header">
                    <div>
                        <h2><i class="bi bi-grid"></i> Category Information</h2>
                        <p>Configure the name and availability of this category.</p>
                    </div>
                </div>

                <div class="pm-card-body">
                    <div class="pm-form-group mb-4">
                        <label for="categoryName">Category Name <span>*</span></label>
                        <input type="text" name="name" id="categoryName" class="form-control" maxlength="100" value="{{ is_string(old('name')) ? old('name') : '' }}" placeholder="e.g. Computer Accessories" required>
                        <small>Choose a clear and unique category name.</small>
                    </div>

                    <div class="pm-form-group">
                        <label for="categoryStatus">Category Status <span>*</span></label>
                        <select name="status" id="categoryStatus" class="form-select" required>
                            <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                            <option value="inactive" @selected(old('status', 'active') === 'inactive')>Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="cg-card-footer">
                    <a href="{{ url('/superadmin/categoryList') }}" class="pm-outline-btn"><i class="bi bi-arrow-left"></i> Cancel</a>
                    <button type="submit" class="pm-primary-btn"><i class="bi bi-check2"></i> Create Category</button>
                </div>
            </section>

            <aside>
                <section class="pm-card">
                    <div class="pm-card-header">
                        <div>
                            <h2>Category Preview</h2>
                            <p>Your new category.</p>
                        </div>
                    </div>

                    <div class="pm-card-body cg-category-preview">
                        <div class="cg-preview-icon"><i class="bi bi-grid"></i></div>
                        <h3 id="previewCategoryName">New Category</h3>
                        <span id="previewCategoryStatus" class="pm-status pm-green">Active</span>

                        <div class="cg-preview-count">
                            <span>Assigned Products</span>
                            <strong>0</strong>
                        </div>
                    </div>
                </section>

                <div class="cg-notice">
                    <div class="cg-notice-icon"><i class="bi bi-lightbulb"></i></div>
                    <div>
                        <strong>Product Organization</strong>
                        <p>After creating this category, open its management page to assign products.</p>
                    </div>
                </div>
            </aside>
        </div>
    </form>
</main>

<script>
    (function() {
        const name = document.getElementById('categoryName');
        const status = document.getElementById('categoryStatus');

        function updateCategoryPreview() {
            document.getElementById('previewCategoryName').textContent = name.value.trim() || 'New Category';

            const active = status.value === 'active';
            const badge = document.getElementById('previewCategoryStatus');

            badge.textContent = active ? 'Active' : 'Inactive';
            badge.className = 'pm-status ' + (active ? 'pm-green' : 'pm-dark');
        }

        name.addEventListener('input', updateCategoryPreview);
        status.addEventListener('change', updateCategoryPreview);

        updateCategoryPreview();
    })();
</script>
</body>
</html>