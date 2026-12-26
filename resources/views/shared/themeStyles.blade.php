@if($activeTheme === 'corporate')
    <link href="{{ $versionedAsset('css/themes/corporate.css') }}" rel="stylesheet">
@elseif($activeTheme === 'minimalist')
    <link href="{{ $versionedAsset('css/themes/minimalist.css') }}" rel="stylesheet">
@endif