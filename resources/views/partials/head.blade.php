<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="color-scheme" content="light dark">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ config('erp.product.name') }}</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
{{-- Apply the theme before first paint to avoid a flash. --}}
<script>
    (function () {
        var t = @json(\App\Support\Ui::theme());
        if (t === 'dark' || (t === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    })();
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
