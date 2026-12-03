@if($activeTheme === 'corporate')
    <link href="{{ asset('css/themes/corporate.css') }}" rel="stylesheet">
@elseif($activeTheme === 'minimalist')
    <link href="{{ asset('css/themes/minimalist.css') }}" rel="stylesheet">
@endif