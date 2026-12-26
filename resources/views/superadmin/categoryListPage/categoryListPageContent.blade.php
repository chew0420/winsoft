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
    @foreach(['success', 'error'] as $type)
        @if(session()->has($type))
            <div class="alert alert-{{ $type === 'success' ? 'success' : 'danger' }} alert-dismissible fade show">
                {{ session()->get($type) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
    @endforeach

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="pm-breadcrumb">
        <a href="{{ url('/superadminHomePage') }}">Dashboard</a>
        <i class="bi bi-chevron-right"></i>
        <span>Category Management</span>
    </div>

    <section class="pm-banner">
        <div>
            <span class="pm-eyebrow">BUSINESS MANAGEMENT</span>
            <h1>Category Management</h1>
            <p>Organize your product catalogue and manage category availability.</p>
        </div>
        <i class="bi bi-grid pm-banner-icon"></i>
    </section>

    <div class="pm-stats-grid">
        @foreach([
            ['Total Categories', 'total', 'bi-grid', 'dark', 'All product categories'],
            ['Active Categories', 'active', 'bi-check-circle', 'green', 'Enabled categories'],
            ['Inactive Categories', 'inactive', 'bi-eye-slash', 'red', 'Disabled categories'],
            ['Uncategorized Products', 'uncategorized', 'bi-box-seam', 'orange', 'Products without a category']
        ] as $stat)
            <article class="pm-stat-card">
                <div class="pm-stat-header">
                    <span>{{ $stat[0] }}</span>
                    <div class="pm-stat-icon pm-{{ $stat[3] }}"><i class="bi {{ $stat[2] }}"></i></div>
                </div>
                <h3>{{ number_format($stats[$stat[1]]) }}</h3>
                <small>{{ $stat[4] }}</small>
            </article>
        @endforeach
    </div>

    <section class="pm-card">
        <div class="pm-card-header">
            <div>
                <h2>Product Categories</h2>
                <p>Manage categories and their associated products.</p>
            </div>
            <a href="{{ url('/superadmin/categoryList/addCategory') }}" class="pm-primary-btn"><i class="bi bi-plus-lg"></i> Add Category</a>
        </div>

        <form method="get" action="{{ url('/superadmin/categoryList') }}" class="cg-filter-bar">
            <div class="pm-search">
                <i class="bi bi-search"></i>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search category name..." aria-label="Search categories">
            </div>

            <select name="status" class="form-select" aria-label="Filter by status">
                <option value="all">All Statuses</option>
                <option value="active" @selected($currentStatus === 'active')>Active</option>
                <option value="inactive" @selected($currentStatus === 'inactive')>Inactive</option>
            </select>

            <button type="submit" class="pm-primary-btn">Search</button>
            <a href="{{ url('/superadmin/categoryList') }}" class="pm-outline-btn"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
        </form>

        <div class="pm-result-bar">
            Showing {{ $categories->firstItem() ?? 0 }} - {{ $categories->lastItem() ?? 0 }} of {{ $categories->total() }} categories
        </div>

        <div class="table-responsive">
            <table class="table pm-table cg-table align-middle">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Total Products</th>
                        <th>Active Products</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td>
                                <div class="cg-category">
                                    <div class="cg-category-icon {{ $category->status === 'active' ? 'pm-blue' : 'pm-dark' }}">
                                        <i class="bi bi-grid"></i>
                                    </div>
                                    <div class="cg-category-info">
                                        <strong>{{ $category->name }}</strong>
                                        <span>Category #{{ $category->category_id }}</span>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <strong class="cg-product-count">{{ $category->products_count }}</strong>
                                <small class="cg-table-caption">Products assigned</small>
                            </td>

                            <td>
                                <strong>{{ $category->active_products_count }}</strong>
                                <div class="cg-progress-track">
                                    <div class="cg-progress-fill" style="width: {{ $category->products_count > 0 ? ($category->active_products_count / $category->products_count) * 100 : 0 }}%"></div>
                                </div>
                            </td>

                            <td>
                                <span class="pm-status pm-{{ $category->status === 'active' ? 'green' : 'dark' }}">
                                    <span></span>{{ ucfirst($category->status) }}
                                </span>
                            </td>

                            <td>
                                <div class="pm-actions">
                                    <a href="{{ url('/superadmin/categoryList/edit/'.$category->category_id) }}" class="pm-outline-btn">
                                        <i class="bi bi-pencil-square"></i> Manage
                                    </a>

                                    <button type="button" class="pm-outline-btn {{ $category->status === 'active' ? 'pm-text-red' : 'pm-text-green' }}"
                                        data-bs-toggle="modal"
                                        data-bs-target="#categoryStatusModal"
                                        data-action="{{ url('/superadmin/categoryList/status/'.$category->category_id) }}"
                                        data-name="{{ $category->name }}"
                                        data-count="{{ $category->products_count }}"
                                        data-status="{{ $category->status === 'active' ? 'inactive' : 'active' }}">
                                        <i class="bi {{ $category->status === 'active' ? 'bi-eye-slash' : 'bi-eye' }}"></i>
                                        {{ $category->status === 'active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="pm-empty">
                                    <i class="bi bi-grid"></i>
                                    <h3>No categories found</h3>
                                    <p>Try changing your filters or create a new category.</p>
                                    <a href="{{ url('/superadmin/categoryList') }}" class="pm-outline-btn">Clear Filters</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($categories->hasPages())
            <div class="pm-pagination">
                @if($categories->onFirstPage())
                    <span class="pm-outline-btn pm-disabled">Previous</span>
                @else
                    <a href="{{ $categories->previousPageUrl() }}" class="pm-outline-btn"><i class="bi bi-chevron-left"></i> Previous</a>
                @endif

                <span>Page {{ $categories->currentPage() }} of {{ $categories->lastPage() }}</span>

                @if($categories->hasMorePages())
                    <a href="{{ $categories->nextPageUrl() }}" class="pm-outline-btn">Next <i class="bi bi-chevron-right"></i></a>
                @else
                    <span class="pm-outline-btn pm-disabled">Next</span>
                @endif
            </div>
        @endif
    </section>

    <div class="cg-notice">
        <div class="cg-notice-icon"><i class="bi bi-info-circle"></i></div>
        <div>
            <strong>Category Availability</strong>
            <p>Deactivating a category preserves all associated products and inventory records. Product availability is managed separately.</p>
        </div>
    </div>
</main>

<div class="modal fade" id="categoryStatusModal" tabindex="-1" aria-labelledby="categoryStatusTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content pm-modal">
            <form method="post" id="categoryStatusForm">
                @csrf
                <input type="hidden" name="status" id="categoryNewStatus">

                <div class="modal-header">
                    <h5 class="modal-title" id="categoryStatusTitle">Category Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="pm-modal-icon" id="categoryModalIcon"><i class="bi bi-grid"></i></div>
                    <h4 id="categoryModalHeading"></h4>
                    <p id="categoryModalDescription"></p>

                    <div class="pm-modal-product">
                        <strong id="categoryModalName"></strong>
                        <small class="cg-modal-count" id="categoryModalCount"></small>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="pm-outline-btn" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="pm-primary-btn" id="categoryConfirmButton">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.getElementById('categoryStatusModal').addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const deactivate = button.dataset.status === 'inactive';

        document.getElementById('categoryStatusForm').action = button.dataset.action;
        document.getElementById('categoryNewStatus').value = button.dataset.status;
        document.getElementById('categoryModalName').textContent = button.dataset.name;
        document.getElementById('categoryModalCount').textContent = button.dataset.count + ' associated product(s)';
        document.getElementById('categoryStatusTitle').textContent = deactivate ? 'Deactivate Category' : 'Activate Category';
        document.getElementById('categoryModalHeading').textContent = deactivate ? 'Deactivate this category?' : 'Activate this category?';

        document.getElementById('categoryModalDescription').textContent = deactivate
            ? 'The category will be marked as inactive. All associated products will remain in the database.'
            : 'This category will be enabled for product organization again.';

        const icon = document.getElementById('categoryModalIcon');
        icon.className = 'pm-modal-icon ' + (deactivate ? 'pm-red' : 'pm-green');
        icon.querySelector('i').className = deactivate ? 'bi bi-eye-slash' : 'bi bi-eye';

        const confirmButton = document.getElementById('categoryConfirmButton');
        confirmButton.textContent = deactivate ? 'Deactivate Category' : 'Activate Category';
        confirmButton.className = 'pm-primary-btn ' + (deactivate ? 'pm-danger-btn' : 'pm-success-btn');
    });
</script>
</body>
</html>