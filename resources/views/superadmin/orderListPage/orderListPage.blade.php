<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management | {{ $websiteSettings->website_name }}</title>
    @include('shared.favicon')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="{{ $versionedAsset('css/superadmin.css') }}" rel="stylesheet">
</head>
<body>
    @include('superadmin.navBar')
    @include('superadmin.orderListPage.orderListPageContent')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ $versionedAsset('js/order-payment.js') }}"></script>
</body>
</html>