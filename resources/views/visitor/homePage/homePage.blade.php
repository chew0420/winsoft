<!DOCTYPE html>
<html>
<head>
    <title>Home | {{ $websiteSettings->website_name }}</title>
    @include('shared.favicon')
    <link href="{{ asset('css/visitor.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    @include('visitor.navBar')
    @include('visitor.homePage.homePageContent')
    @include('footer')
</body>
</html>