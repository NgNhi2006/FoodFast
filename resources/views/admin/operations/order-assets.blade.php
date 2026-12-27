@once
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/order-desk.css') }}?v={{ filemtime(public_path('css/order-desk.css')) }}">
        <script defer src="{{ asset('js/order-desk.js') }}?v={{ filemtime(public_path('js/order-desk.js')) }}"></script>
    @endpush
@endonce
