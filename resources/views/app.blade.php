<!DOCTYPE html>
@php($appearance = \App\Support\Appearance::current())
@php($appVersion = \App\Support\AppVersion::current())
<html lang="de-CH" @if ($appearance['theme'] !== \App\Support\Appearance::STANDARD) data-theme="{{ $appearance['theme'] }}" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="EduKSX-Flow – Verwaltungsabläufe der Schule steuern und nachweisen.">
        {{-- Suchmaschinen: nur öffentliche Seiten und nur mit Freigabe der Administration --}}
        <meta name="robots" content="{{ \EduKSX\Core\Http\SearchIndex::meta(request()) }}">
        <meta name="referrer" content="strict-origin-when-cross-origin">

        {{-- Symbole und Web-Manifest: Dateien aus @eduksx/ui, erzeugt von scripts/eduksx-icons.mjs --}}
        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="apple-mobile-web-app-title" content="Flow">
        <meta name="theme-color" content="#222222">

        @include('partials.color-scheme')

        {{-- Laufende Version für den Hinweis «Neue Version verfügbar»; Vergleich mit /version.json --}}
        <meta name="app-version" content="{{ $appVersion['version'] }}" data-stage="{{ $appVersion['stage'] }}" data-build="{{ $appVersion['build'] ?? '' }}">

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'EduKSX-Flow') }}</title>
        </x-inertia::head>
    </head>
    <body class="bg-background font-sans text-foreground antialiased">
        <div id="new-version"></div>
        <x-inertia::app />
    </body>
</html>
