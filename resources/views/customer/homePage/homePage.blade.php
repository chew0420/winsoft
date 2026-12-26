<!DOCTYPE html>
<html lang="en" data-theme="{{ $activeTheme }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $websiteSettings->website_name }} | Your Trusted IT Partner</title>
    @include('shared.favicon')
    <meta name="description" content="Discover IT products, computer accessories and professional technical services at {{ $websiteSettings->website_name }}.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="{{ $versionedAsset('css/customer.css') }}" rel="stylesheet">
    @include('shared.themeStyles')
</head>
<body>
    @include('customer.navBar')
    @include('customer.homePage.homePageContent')
    @include('footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>