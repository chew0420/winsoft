<!DOCTYPE html>
<html lang="en" data-theme="{{ $activeTheme }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping | {{ $websiteSettings->website_name }}</title>
    @include('shared.favicon')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="{{ $versionedAsset('css/customer.css') }}" rel="stylesheet">
    @include('shared.themeStyles')
</head>
<body>
    @include('customer.navBar')
    @include('customer.shopPage.shopPageContent')
    @include('footer')
</body>
</html>