<!DOCTYPE html>
<html lang="en" data-theme="{{ $activeTheme }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store Location | {{ $websiteSettings->website_name }}</title>
    @include('shared.favicon')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="{{ $versionedAsset('css/visitor.css') }}" rel="stylesheet">
    @include('shared.themeStyles')
</head>
<body>
    @include('visitor.navBar')
    @include('visitor.storeLocationPage.storeLocationPageContent')
    @include('footer')
</body>
</html>