<!DOCTYPE html>
<html lang="en" data-theme="{{ $theme }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $page->page_name }} Preview</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link rel="stylesheet" href="{{ $versionedAsset('css/'.$userType.'.css') }}">

    @if($theme === 'corporate')
        <link rel="stylesheet" href="{{ $versionedAsset('css/themes/corporate.css') }}">
    @elseif($theme === 'minimalist')
        <link rel="stylesheet" href="{{ $versionedAsset('css/themes/minimalist.css') }}">
    @endif

    <style>
        body {
            margin: 0;
        }

        .homepage-preview-content a,
        .homepage-preview-content button,
        .homepage-preview-content input,
        .homepage-preview-content select,
        .homepage-preview-content textarea {
            pointer-events: none;
        }
    </style>
</head>
<body>
    @php
        $wrapperClass = match($theme) {
            'corporate' => 'cp-home',
            'minimalist' => 'ml-home',
            default => 'vh-page'
        };
    @endphp

    <main class="homepage-preview-content {{ $wrapperClass }}" inert>
        @forelse($sections as $section)
            {!! $section->render($userType, $theme) !!}
        @empty
            <div class="container py-5 text-center text-muted">
                No active sections to preview.
            </div>
        @endforelse
    </main>
</body>
</html>