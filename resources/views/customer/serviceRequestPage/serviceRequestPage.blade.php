<!DOCTYPE html>
<html lang="en" data-theme="{{ $activeTheme }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Service Requests | {{ $websiteSettings->website_name }}</title>
    @include('shared.favicon')
    <link href="{{ $versionedAsset('css/customer.css') }}" rel="stylesheet">
    @include('shared.themeStyles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    @include('customer.navBar')
    @include('customer.serviceRequestPage.serviceRequestPageContent')
    @include('footer')
</body>
</html>