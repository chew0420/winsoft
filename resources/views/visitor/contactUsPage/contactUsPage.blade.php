<!DOCTYPE html>
<html>
<head>
    <title>Contact Us | {{ $websiteSettings->website_name }}</title>
    @include('shared.favicon')
    <link href="{{ asset('css/visitor.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    @include('visitor.navBar')
    @include('visitor.contactUsPage.contactUsPageContent')
    @include('footer')
</body>
</html>