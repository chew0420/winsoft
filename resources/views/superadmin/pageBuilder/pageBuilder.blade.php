<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Builder | {{ $websiteSettings->website_name }}</title>
    @include('shared.favicon')
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="{{ asset('css/superadmin.css') }}?v={{ filemtime(public_path('css/superadmin.css')) }}" rel="stylesheet"/>
</head>
<body>
    @include('superadmin.navBar')
    @include('superadmin.pageBuilder.pageBuilderContent')
</body>
</html>
