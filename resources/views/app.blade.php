<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Google Tag Manager (production only) --}}
        @production
            <script async src="https://www.googletagmanager.com/gtm.js?id=GTM-WKP9MQM8"></script>
            <script>
              window.dataLayer = window.dataLayer || [];
              function gtag(){dataLayer.push(arguments);}
              gtag('js', new Date());
            </script>
        @endproduction

        {{-- CR-010: ShowmElo icons --}}
        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/assets/images/svg/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/assets/images/png/icono-app.png">
        <link rel="manifest" href="/site.webmanifest">
        <meta name="theme-color" content="#0D0D14">

        @routes
        @viteReactRefresh
        @vite(['resources/js/app.tsx'])
        {{-- SSR pages (CR-011) bring their own <title> here; the one below is only for client-rendered pages. --}}
        @inertiaHead
        @empty($__inertiaSsrResponse)
            <title inertia>{{ match (true) {
                request()->routeIs('home') => __('landing.meta_title').' · '.config('app.name'),
                request()->routeIs('legal.terms') => __('landing.legal_title_terms').' · '.config('app.name'),
                request()->routeIs('legal.privacy') => __('landing.legal_title_privacy').' · '.config('app.name'),
                default => config('app.name', 'Laravel'),
            } }}</title>
        @endempty

        @if (request()->routeIs('home', 'legal.terms', 'legal.privacy'))
            @include('partials.seo')
        @endif
    </head>
    <body class="font-sans antialiased bg-ink-950">
        @inertia
        @if (request()->routeIs('home'))
            <noscript>
                <div style="max-width:40rem;margin:3rem auto;padding:0 1.5rem;color:#d6d6e3;font-family:system-ui,sans-serif">
                    <h1>{{ config('app.name') }} — {{ __('landing.meta_title') }}</h1>
                    <p>{{ __('landing.meta_description') }}</p>
                    <p>{{ __('landing.noscript') }}</p>
                </div>
            </noscript>
        @endif
    </body>
</html>
