<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Winsoft Solution</title>
    <link href="/css/staff.css" rel="stylesheet"/>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar - fixed position -->
        <div class="sidebar">
            <div class="p-3">
                <h4 class="text-white text-center py-2 mb-2">
                    <img src="{{ $websiteSettings->logo_url }}" alt="{{ $websiteSettings->website_name }}">
                    {{ $websiteSettings->website_name }}<br>
                    <small class="fs-6">Staff Panel</small>
                </h4>
                <nav class="nav flex-column">
                    <a href="/staffHomePage" class="nav-link">
                        <i class="bi bi-cart"></i> Manage Order
                    </a>
                    <a href="/staff/productList" class="nav-link">
                        <i class="bi bi-box-seam"></i> Manage Product
                    </a>
                    <a href="/staff/categoryList" class="nav-link">
                        <i class="bi bi-grid"></i> Manage Category
                    </a>
                    <a href="{{ url('/staff/customerMessages') }}" class="nav-link {{ request()->is('staff/customerMessages*') ? 'active' : '' }}">
                        <i class="bi bi-envelope"></i> Customer Messages
                    </a>
                    <hr class="bg-light">
                    <a href="/logout" class="nav-link">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </nav>
            </div>
        </div>
    </div>
    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>