<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="theme-color" content="#1e3a8a">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="SIAKAD">
        <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
        <link rel="icon" type="image/png" href="{{ asset('yapesdai.png') }}">
        <meta name="description" content="YAPESDAI — Sistem Informasi Akademik dan SPMB resmi Yayasan Pengembangan Sumberdaya Insani.">
        <meta property="og:title" content="YAPESDAI — Sistem Informasi Akademik &amp; SPMB">
        <meta property="og:description" content="Portal resmi YAPESDAI untuk layanan akademik dan Sistem Penerimaan Murid Baru (SPMB).">
        <meta property="og:image" content="{{ asset('yapesdai.png') }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="YAPESDAI">

        <title inertia>YAPESDAI — Sistem Informasi Akademik &amp; SPMB</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @routes
        @viteReactRefresh
        @vite(['resources/js/app.jsx', "resources/js/Pages/{$page['component']}.jsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased tracking-tight">
        @inertia
        <script>
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/sw.js').catch((error) => {
                    console.error('Service worker registration failed:', error);
                });
            }
        </script>
    </body>
</html>
