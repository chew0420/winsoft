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
        <span>Product Management</span>
    </div>

    <section class="pm-banner">
        <div>
            <span class="pm-eyebrow">BUSINESS MANAGEMENT</span>
            <h1>Product Management</h1>
            <p>Manage your product catalogue, pricing, inventory and product availability.</p>
        </div>
        <i class="bi bi-box-seam pm-banner-icon"></i>
    </section>

    <div class="pm-stats-grid">
        @foreach([
            ['Total Products', 'total', 'bi-box-seam', 'dark', 'All catalogue products'],
            ['Active Products', 'active', 'bi-check-circle', 'green', $stats['inactive'].' inactive products'],
            ['Low Stock', 'low_stock', 'bi-exclamation-triangle', 'orange', 'At or below minimum stock'],
            ['Out of Stock', 'out_of_stock', 'bi-box', 'red', 'Requires replenishment']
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
                <h2>Product Catalogue</h2>
                <p>Browse and manage products available in your store.</p>
            </div>
            <a href="{{ url('/superadmin/productList/addProduct') }}" class="pm-primary-btn"><i class="bi bi-plus-lg"></i> Add Product</a>
        </div>

        <form method="get" action="{{ url('/superadmin/productList') }}" class="pm-filter-bar">
            <div class="pm-search">
                <i class="bi bi-search"></i>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search products..." aria-label="Search products">
            </div>

            <select name="category" class="form-select" aria-label="Category filter">
                <option value="all">All Categories</option>
                <option value="uncategorized" @selected($currentCategory === 'uncategorized')>Uncategorized</option>
                @foreach($categories as $category)
                    <option value="{{ $category->category_id }}" @selected((string)$currentCategory === (string)$category->category_id)>
                        {{ $category->name }}{{ $category->status === 'inactive' ? ' (Inactive)' : '' }}
                    </option>
                @endforeach
            </select>

            <select name="status" class="form-select" aria-label="Status filter">
                <option value="all">All Statuses</option>
                <option value="active" @selected($currentStatus === 'active')>Active</option>
                <option value="inactive" @selected($currentStatus === 'inactive')>Inactive</option>
            </select>

            <select name="stock" class="form-select" aria-label="Stock filter">
                <option value="all">All Stock Levels</option>
                <option value="normal" @selected($currentStock === 'normal')>In Stock</option>
                <option value="low" @selected($currentStock === 'low')>Low Stock</option>
                <option value="out" @selected($currentStock === 'out')>Out of Stock</option>
            </select>

            <button type="submit" class="pm-primary-btn">Search</button>
            <a href="{{ url('/superadmin/productList') }}" class="pm-outline-btn"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
        </form>

        <div class="pm-result-bar">
            Showing {{ $products->firstItem() ?? 0 }} - {{ $products->lastItem() ?? 0 }} of {{ $products->total() }} products
        </div>

        <div class="table-responsive">
            <table class="table pm-table align-middle">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Inventory</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($products as $product)
                        @php
                            $stockClass = $product->stock_quantity <= 0 ? 'red' : ($product->stock_quantity <= $product->min_stock_level ? 'orange' : 'green');
                            $stockLabel = $stockClass === 'red' ? 'Out of Stock' : ($stockClass === 'orange' ? 'Low Stock' : 'In Stock');
                        @endphp

                        <tr>
                            <td>
                                <div class="pm-product">
                                    <div class="pm-product-image">
                                        @if($product->image && is_file(public_path($product->image)))
                                            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" loading="lazy">
                                        @else
                                            <i class="bi bi-image"></i>
                                        @endif
                                    </div>

                                    <div class="pm-product-info">
                                        <strong>{{ $product->name }}</strong>
                                        <span>Product #{{ $product->product_id }}</span>
                                        <small>{{ \Illuminate\Support\Str::limit(strip_tags($product->description), 55) }}</small>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="pm-category-label">{{ $product->category->name ?? 'Uncategorized' }}</span>
                            </td>

                            <td>
                                <strong class="pm-price">RM {{ number_format($product->price, 2) }}</strong>
                            </td>

                            <td>
                                <div class="pm-stock-info">
                                    <strong>{{ $product->stock_quantity }} units</strong>
                                    <span class="pm-stock-label pm-{{ $stockClass }}">{{ $stockLabel }}</span>
                                    <small>Min. stock: {{ $product->min_stock_level }}</small>
                                </div>
                            </td>

                            <td>
                                <span class="pm-status pm-{{ $product->status === 'active' ? 'green' : 'dark' }}">
                                    <span></span>{{ ucfirst($product->status) }}
                                </span>
                            </td>

                            <td>
                                <div class="pm-actions">
                                    <a href="{{ url('/superadmin/productList/edit/'.$product->product_id) }}" class="pm-outline-btn"><i class="bi bi-pencil-square"></i> Edit</a>

                                    <button type="button" class="pm-outline-btn {{ $product->status === 'active' ? 'pm-text-red' : 'pm-text-green' }}"
                                        data-bs-toggle="modal"
                                        data-bs-target="#productStatusModal"
                                        data-action="{{ url('/superadmin/productList/status/'.$product->product_id) }}"
                                        data-name="{{ $product->name }}"
                                        data-status="{{ $product->status === 'active' ? 'inactive' : 'active' }}">
                                        <i class="bi {{ $product->status === 'active' ? 'bi-eye-slash' : 'bi-eye' }}"></i>
                                        {{ $product->status === 'active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="pm-empty">
                                    <i class="bi bi-box-seam"></i>
                                    <h3>No products found</h3>
                                    <p>Try changing your filters or add a new product.</p>
                                    <a href="{{ url('/superadmin/productList') }}" class="pm-outline-btn">Clear Filters</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="pm-pagination">
                @if($products->onFirstPage())
                    <span class="pm-outline-btn pm-disabled">Previous</span>
                @else
                    <a href="{{ $products->previousPageUrl() }}" class="pm-outline-btn"><i class="bi bi-chevron-left"></i> Previous</a>
                @endif

                <span>Page {{ $products->currentPage() }} of {{ $products->lastPage() }}</span>

                @if($products->hasMorePages())
                    <a href="{{ $products->nextPageUrl() }}" class="pm-outline-btn">Next <i class="bi bi-chevron-right"></i></a>
                @else
                    <span class="pm-outline-btn pm-disabled">Next</span>
                @endif
            </div>
        @endif
    </section>
</main>

<div class="modal fade" id="productStatusModal" tabindex="-1" aria-labelledby="productStatusTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content pm-modal">
            <form method="post" id="productStatusForm">
                @csrf
                <input type="hidden" name="status" id="productNewStatus">

                <div class="modal-header">
                    <h5 class="modal-title" id="productStatusTitle">Product Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="pm-modal-icon" id="productModalIcon"><i class="bi bi-box-seam"></i></div>
                    <h4 id="productModalHeading"></h4>
                    <p id="productModalDescription"></p>
                    <div class="pm-modal-product" id="productModalName"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="pm-outline-btn" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="pm-primary-btn" id="productConfirmButton">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.getElementById('productStatusModal').addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const deactivate = button.dataset.status === 'inactive';

        document.getElementById('productStatusForm').action = button.dataset.action;
        document.getElementById('productNewStatus').value = button.dataset.status;
        document.getElementById('productModalName').textContent = button.dataset.name;
        document.getElementById('productStatusTitle').textContent = deactivate ? 'Deactivate Product' : 'Activate Product';
        document.getElementById('productModalHeading').textContent = deactivate ? 'Deactivate this product?' : 'Activate this product?';

        document.getElementById('productModalDescription').textContent = deactivate
            ? 'The product will be marked as inactive. Its information and historical records will be preserved.'
            : 'The product will be marked as active again. Customer availability also depends on the current stock.';

        const icon = document.getElementById('productModalIcon');
        icon.className = 'pm-modal-icon ' + (deactivate ? 'pm-red' : 'pm-green');
        icon.querySelector('i').className = deactivate ? 'bi bi-eye-slash' : 'bi bi-eye';

        const confirmButton = document.getElementById('productConfirmButton');
        confirmButton.textContent = deactivate ? 'Deactivate Product' : 'Activate Product';
        confirmButton.className = 'pm-primary-btn ' + (deactivate ? 'pm-danger-btn' : 'pm-success-btn');
    });
</script>
</body>
</html> 