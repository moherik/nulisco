<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#7c3aed">

    {{-- Base SEO meta for crawlers that do not run JavaScript. The data-inertia
         attributes let Inertia's head manager swap these tags (matched by the
         SeoHead.vue head-key) instead of duplicating them after mount. --}}
    @php($seo = config('nulisco.seo'))
    <meta name="description" content="{{ $seo['description'] }}" data-inertia="description">
    <meta name="robots" content="index,follow" data-inertia="robots">
    <meta property="og:type" content="website" data-inertia="og:type">
    <meta property="og:site_name" content="{{ $seo['site_name'] }}" data-inertia="og:site_name">
    <meta property="og:title" content="{{ $seo['site_name'] }}" data-inertia="og:title">
    <meta property="og:description" content="{{ $seo['description'] }}" data-inertia="og:description">
    <meta property="og:locale" content="{{ $seo['locale'] }}" data-inertia="og:locale">
    <meta name="twitter:card" content="summary" data-inertia="twitter:card">
    <meta name="twitter:title" content="{{ $seo['site_name'] }}" data-inertia="twitter:title">
    <meta name="twitter:description" content="{{ $seo['description'] }}" data-inertia="twitter:description">

    <title inertia>{{ $seo['site_name'] }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>

<body>
    @inertia
</body>

</html>