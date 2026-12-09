@props(['title' => null, 'description' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#0a1f28">
    <title>{{ $title ? $title.' · MyFKLab' : 'MyFKLab · Faculty of Computing' }}</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif
    <link rel="preload" href="/fonts/geist.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/newsreader.woff2" as="font" type="font/woff2" crossorigin>
    {{-- Kept inline: the dev server injects stylesheets late, and a late opt-in cancels the transition. --}}
    <style>@view-transition { navigation: auto; } @media (prefers-reduced-motion: reduce) { @view-transition { navigation: none; } }</style>
    {{ $head ?? '' }}
    @vite(['resources/css/public.css', 'resources/js/public.js'])
</head>
<body {{ $attributes }}>
    {{ $slot }}
</body>
</html>
