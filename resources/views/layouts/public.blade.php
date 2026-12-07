<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#fbf7f1">
    @hasSection('noindex')
        <meta name="robots" content="noindex">
    @endif
    <title>@yield('title', 'Core Pilates Studio · Rezervo klasën')</title>
    <meta name="description" content="@yield('description', 'Rezervo klasën tënde të Reformer Pilates në Core Pilates Studio, Ferizaj. Pa llogari, pagesa në studio.')">
    @include('partials.favicons')

    {{-- How the link looks when shared on Instagram, WhatsApp, Facebook, Viber... --}}
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Core Pilates Studio">
    <meta property="og:locale" content="sq_AL">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', 'Core Pilates Studio · Rezervo klasën')">
    <meta property="og:description" content="@yield('description', 'Rezervo klasën tënde të Reformer Pilates në Core Pilates Studio, Ferizaj. Pa llogari, pagesa në studio.')">
    <meta property="og:image" content="{{ asset('images/social-preview.jpg') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Salla e Reformer-ave në Core Pilates Studio, Ferizaj">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fraunces:400,500,600|manrope:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream font-sans text-espresso antialiased">
    @yield('body')
</body>
</html>
