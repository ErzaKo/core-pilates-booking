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
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fraunces:400,500,600|manrope:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream font-sans text-espresso antialiased">
    @yield('body')
</body>
</html>
