<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="JVL Star Cable TV — 100% fiber internet plans for homes and businesses in Tacurong City, Sultan Kudarat.">
        <meta name="theme-color" content="#006CB4">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="JVL Star Internet and Cable TV">
        <meta property="og:title" content="JVL Star Internet and Cable TV — Fiber plans">
        <meta property="og:description" content="100% fiber internet plans for homes and businesses. Free installation, 24/7 support.">
        <meta property="og:image" content="{{ url('/images/og-image.png') }}">
        <meta property="og:url" content="{{ url('/') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @inertiaHead
    </head>
    <body class="bg-navy-950 text-slate-200 font-sans antialiased">
        @inertia
    </body>
</html>
