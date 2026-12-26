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
        <a href="{{ url('/superadmin/categoryList') }}">Category Management</a>
        <i class="bi bi-chevron-right"></i>
        <span>Edit Category</span>
    </div>

    <section class="pm-banner">
        <div>
            <span class="pm-eyebrow">CATEGORY #{{ $category->category_id }}</span>
            <h1>{{ $category->name }}</h1>
            <p>Manage category information, product assignments and availability.</p>
            <span class="cg-banner-status">{{ ucfirst($category->status) }}</span>
        </div>
        <i class="bi bi-grid pm-banner-icon"></i>
    </section>

    <div class="pm-stats-grid">
        @foreach([
            ['Total Products', 'total', 'bi-box-seam', 'dark', 'Products in this category'],
            ['Active Products', 'active', 'bi-check-circle', 'green', $categoryStats['inactive'].' inactive products'],
            ['Low Stock', 'low_stock', 'bi-exclamation-triangle', 'orange', 'Requires stock attention'],
            ['Out of Stock', 'out_of_stock', 'bi-box', 'red', 'Requires replenishment']
        ] as $stat)
            <article class="pm-stat-card">
                <div class="pm-stat-header">
                    <span>{{ $stat[0] }}</span>
                    <div class="pm-stat-icon pm-{{ $stat[3] }}"><i class="bi {{ $stat[2] }}"></i></div>
                </div>
                <h3>{{ $categoryStats[$stat[1]] }}</h3>
                <small>{{ $stat[4] }}</small>
            </article>
        @endforeach
    </div>

    <section class="pm-card">
        <div class="pm-card-header">
            <div>
                <h2><i class="bi bi-pencil-square"></i> Category Information</h2>
                <p>Update the category name and status.</p>
            </div>
        </div>

        <form method="post" action="{{ url('/superadmin/categoryList/update/'.$category->category_id) }}">
            @csrf

            <div class="pm-card-body pm-form-grid">
                <div class="pm-form-group">
                    <label for="categoryName">Category Name <span>*</span></label>
                    <input type="text" name="name" id="categoryName" class="form-control" value="{{ is_string(old('name')) ? old('name') : $category->name }}" maxlength="100" required>
                </div>

                <div class="pm-form-group">
                    <label for="categoryStatus">Category Status <span>*</span></label>
                    <select name="status" id="categoryStatus" class="form-select" required>
                        <option value="active" @selected(old('status', $category->status) === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $category->status) === 'inactive')>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="cg-card-footer">
                <a href="{{ url('/superadmin/categoryList') }}" class="pm-outline-btn"><i class="bi bi-arrow-left"></i> Back to Categories</a>
                <button type="submit" class="pm-primary-btn"><i class="bi bi-check2"></i> Save Changes</button>
            </div>
        </form>
    </section>

    <section class="pm-card">
        <div class="pm-card-header">
            <div>
                <h2>Assigned Products</h2>
                <p>{{ $productCount }} product(s) currently assigned to this category.</p>
            </div>

            <button type="button" class="pm-primary-btn" data-bs-toggle="modal" data-bs-target="#assignProductsModal" @disabled($category->status !== 'active' || $availableProducts->isEmpty())>
                <i class="bi bi-plus-lg"></i> Assign Products
            </button>
        </div>

        @if($category->status !== 'active')
            <div class="cg-inline-notice">
                <i class="bi bi-info-circle"></i> Activate this category before assigning additional products.
            </div>
        @elseif($availableProducts->isEmpty())
            <div class="cg-inline-notice">
                <i class="bi bi-info-circle"></i> There are currently no uncategorized products available to assign.
            </div>
        @endif

        <form method="get" action="{{ url('/superadmin/categoryList/edit/'.$category->category_id) }}" class="cg-product-search">
            <div class="pm-search">
                <i class="bi bi-search"></i>
                <input type="search" name="product_search" value="{{ $productSearch }}" placeholder="Search products in this category..." aria-label="Search assigned products">
            </div>
            <button type="submit" class="pm-primary-btn">Search</button>
            <a href="{{ url('/superadmin/categoryList/edit/'.$category->category_id) }}" class="pm-outline-btn">Reset</a>
        </form>

        <div class="pm-result-bar">
            Showing {{ $products->firstItem() ?? 0 }} - {{ $products->lastItem() ?? 0 }} of {{ $products->total() }} products
        </div>

        <div class="table-responsive">
            <table class="table pm-table cg-product-table align-middle">
                <thead>
                    <tr>
                        <th>Product</th>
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
                                    </div>
                                </div>
                            </td>

                            <td><strong class="pm-price">RM {{ number_format($product->price, 2) }}</strong></td>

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
                                    <a href="{{ url('/superadmin/productList/edit/'.$product->product_id) }}" class="pm-outline-btn">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </a>

                                    <button type="button" class="pm-outline-btn pm-text-red"
                                        data-bs-toggle="modal"
                                        data-bs-target="#removeProductModal"
                                        data-action="{{ url('/superadmin/categoryList/'.$category->category_id.'/removeProduct/'.$product->product_id) }}"
                                        data-name="{{ $product->name }}">
                                        <i class="bi bi-link-45deg"></i> Remove
                                    </button>
                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="pm-empty">
                                    <i class="bi bi-box-seam"></i>
                                    <h3>No products found</h3>
                                    <p>{{ $productCount === 0 ? 'Assign products to start organizing this category.' : 'No products match your search.' }}</p>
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

    <div class="cg-notice">
        <div class="cg-notice-icon"><i class="bi bi-shield-check"></i></div>
        <div>
            <strong>Safe Product Organization</strong>
            <p>Removing a product from this category will only clear its category assignment. Its image, pricing, inventory and historical orders will remain unchanged.</p>
        </div>
    </div>
</main>

{{-- Remove Product Modal --}}
<div class="modal fade" id="removeProductModal" tabindex="-1" aria-labelledby="removeProductTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content pm-modal">
            <form method="post" id="removeProductForm">
                @csrf
                @method('DELETE')

                <div class="modal-header">
                    <h5 class="modal-title" id="removeProductTitle">Remove Product from Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="pm-modal-icon pm-orange"><i class="bi bi-link-45deg"></i></div>
                    <h4>Remove this product?</h4>
                    <p>The product will become uncategorized. The product itself will not be deleted.</p>
                    <div class="pm-modal-product" id="removeProductName"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="pm-outline-btn" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="pm-primary-btn pm-danger-btn">Remove Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Assign Products Modal --}}
<div class="modal fade" id="assignProductsModal" tabindex="-1" aria-labelledby="assignProductsTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content pm-modal">
            <form method="post" action="{{ url('/superadmin/categoryList/'.$category->category_id.'/assignProducts') }}" id="assignProductsForm">
                @csrf

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="assignProductsTitle">Assign Products</h5>
                        <small class="cg-modal-subtitle">Add uncategorized products to {{ $category->name }}.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="cg-assign-body">
                    <div class="pm-search">
                        <i class="bi bi-search"></i>
                        <input type="search" id="assignProductSearch" placeholder="Search available products..." aria-label="Search available products">
                    </div>

                    <div class="cg-selection-bar">
                        <label>
                            <input type="checkbox" class="form-check-input" id="selectAllProducts">
                            Select all visible
                        </label>
                        <span id="selectedProductCount">0 selected</span>
                    </div>

                    <div class="cg-assign-list" id="assignProductList">
                        @forelse($availableProducts as $product)
                            <label class="cg-assign-item" data-search="{{ $product->name }} {{ $product->product_id }}">
                                <input type="checkbox" name="product_ids[]" value="{{ $product->product_id }}" class="form-check-input cg-product-checkbox">

                                <div class="cg-assign-image">
                                    @if($product->image && is_file(public_path($product->image)))
                                        <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" loading="lazy">
                                    @else
                                        <i class="bi bi-image"></i>
                                    @endif
                                </div>

                                <div class="cg-assign-info">
                                    <strong>{{ $product->name }}</strong>
                                    <span>Product #{{ $product->product_id }} · {{ $product->stock_quantity }} units</span>
                                </div>

                                <div class="cg-assign-price">
                                    <strong>RM {{ number_format($product->price, 2) }}</strong>
                                    <span class="pm-status pm-{{ $product->status === 'active' ? 'green' : 'dark' }}">{{ ucfirst($product->status) }}</span>
                                </div>
                            </label>
                        @empty
                            <div class="pm-empty">
                                <i class="bi bi-box"></i>
                                <h3>No available products</h3>
                                <p>All products already belong to a category.</p>
                            </div>
                        @endforelse
                    </div>

                    <div class="cg-no-matches" id="assignNoMatches" hidden>No products match your search.</div>
                    <small class="cg-selection-hint">You can assign up to 100 products at a time.</small>
                </div>

                <div class="modal-footer">
                    <button type="button" class="pm-outline-btn" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="pm-primary-btn" id="assignProductsButton" disabled>
                        <i class="bi bi-check2"></i> Assign Selected Products
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function() {
        document.getElementById('removeProductModal').addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;

            document.getElementById('removeProductForm').action = button.dataset.action;
            document.getElementById('removeProductName').textContent = button.dataset.name;
        });

        const search = document.getElementById('assignProductSearch');
        const items = Array.from(document.querySelectorAll('.cg-assign-item'));
        const checkboxes = Array.from(document.querySelectorAll('.cg-product-checkbox'));
        const selectAll = document.getElementById('selectAllProducts');
        const countLabel = document.getElementById('selectedProductCount');
        const assignButton = document.getElementById('assignProductsButton');
        const noMatches = document.getElementById('assignNoMatches');
        const maxSelection = 100;

        function getVisibleCheckboxes() {
            return items.filter(item => !item.hidden).map(item => item.querySelector('.cg-product-checkbox'));
        }

        function updateSelection() {
            const selected = checkboxes.filter(checkbox => checkbox.checked);
            const visible = getVisibleCheckboxes();
            const visibleSelected = visible.filter(checkbox => checkbox.checked);

            countLabel.textContent = selected.length + ' selected';
            assignButton.disabled = selected.length === 0 || selected.length > maxSelection;

            selectAll.checked = visible.length > 0 && visibleSelected.length === visible.length;
            selectAll.indeterminate = visibleSelected.length > 0 && visibleSelected.length < visible.length;
            selectAll.disabled = visible.length === 0;

            checkboxes.forEach(checkbox => {
                checkbox.disabled = selected.length >= maxSelection && !checkbox.checked;
            });
        }

        search.addEventListener('input', function() {
            const keyword = this.value.trim().toLowerCase();
            let visibleCount = 0;

            items.forEach(item => {
                const matches = item.dataset.search.toLowerCase().includes(keyword);
                item.hidden = !matches;

                if(matches) {
                    visibleCount++;
                }
            });

            noMatches.hidden = visibleCount > 0 || items.length === 0;

            updateSelection();
        });

        selectAll.addEventListener('change', function() {
            let selectedCount = checkboxes.filter(checkbox => checkbox.checked).length;

            getVisibleCheckboxes().forEach(checkbox => {
                if(!this.checked) {
                    checkbox.checked = false;
                } else if(!checkbox.checked && selectedCount < maxSelection) {
                    checkbox.checked = true;
                    selectedCount++;
                }
            });

            updateSelection();
        });

        checkboxes.forEach(checkbox => checkbox.addEventListener('change', updateSelection));

        document.getElementById('assignProductsForm').addEventListener('submit', function(event) {
            const selectedCount = checkboxes.filter(checkbox => checkbox.checked).length;

            if(selectedCount === 0 || selectedCount > maxSelection) {
                event.preventDefault();
                return;
            }

            assignButton.disabled = true;
        });

        document.getElementById('assignProductsModal').addEventListener('hidden.bs.modal', function() {
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
                checkbox.disabled = false;
            });

            search.value = '';
            items.forEach(item => item.hidden = false);
            noMatches.hidden = true;

            updateSelection();
        });

        updateSelection();
    })();
</script>
</body>
</html>