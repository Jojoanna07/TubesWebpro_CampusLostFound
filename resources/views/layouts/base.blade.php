<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Katalog Barang') — Campus Lost &amp; Found</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=mulish:400,500,600,700,800" rel="stylesheet">
    {{-- Ikon yang sama dengan App\Support\Icon, dipakai oleh JavaScript (client-side rendering) --}}
    <script>window.__ICONS = @json(\App\Support\Icon::PATHS);</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    @yield('body')
</body>
</html>
