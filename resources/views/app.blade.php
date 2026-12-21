<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        @if (request()->routeIs('home'))
            {{-- AC-006-09: server-side, crawlers and link previews do not run JS. --}}
            <meta name="description" content="{{ __('landing.meta_description') }}">
            <meta property="og:type" content="website">
            <meta property="og:site_name" content="{{ config('app.name') }}">
            <meta property="og:title" content="{{ config('app.name') }} — {{ __('landing.meta_title') }}">
            <meta property="og:description" content="{{ __('landing.meta_description') }}">
            <meta property="og:url" content="{{ url('/') }}">
            <meta property="og:image" content="{{ asset('og.png') }}">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta name="twitter:card" content="summary_large_image">
        @endif

        @routes
        @viteReactRefresh
        @vite(['resources/js/app.tsx'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-neutral-950">
        @inertia
        @if (request()->routeIs('home'))
            <noscript>
                <div style="max-width:40rem;margin:3rem auto;padding:0 1.5rem;color:#e5e5e5;font-family:system-ui,sans-serif">
                    <h1>{{ config('app.name') }} — {{ __('landing.meta_title') }}</h1>
                    <p>{{ __('landing.meta_description') }}</p>
                    <p>{{ __('landing.noscript') }}</p>
                </div>
            </noscript>
        @endif
    </body>
</html>
