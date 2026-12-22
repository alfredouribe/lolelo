{{--
    CR-011 / AC-006-09: SEO tags rendered by the server for the public pages, independent of the SSR process
    (crawlers and link previews do not run JS). The landing serves es and en on the same path (CR-007);
    ?lang=es|en are the language URLs behind hreflang and `/` is the x-default.
--}}
@php
    $base = rtrim(config('app.url'), '/');
    $locale = app()->getLocale();
    $isHome = request()->routeIs('home');
    $lang = in_array(request()->query('lang'), ['es', 'en'], true) ? request()->query('lang') : null;
    $canonical = $isHome ? $base.'/'.($lang ? '?lang='.$lang : '') : $base.'/'.ltrim(request()->path(), '/');
    $title = $isHome
        ? config('app.name').' — '.__('landing.meta_title')
        : __('landing.legal_title_'.(request()->routeIs('legal.terms') ? 'terms' : 'privacy')).' · '.config('app.name');
    $description = $isHome
        ? __('landing.meta_description')
        : __('landing.legal_description_'.(request()->routeIs('legal.terms') ? 'terms' : 'privacy'), ['app' => config('app.name')]);
@endphp
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $canonical }}">
@if ($isHome)
    <link rel="alternate" hreflang="es" href="{{ $base }}/?lang=es">
    <link rel="alternate" hreflang="en" href="{{ $base }}/?lang=en">
    <link rel="alternate" hreflang="x-default" href="{{ $base }}/">
@endif
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:locale" content="{{ $locale === 'es' ? 'es_MX' : 'en_US' }}">
<meta property="og:image" content="{{ $base }}/og.png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ config('app.name') }} — Your rank. Your style.">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $base }}/og.png">
@if ($isHome)
    {{-- The hero headline font (Inter UI, app.css): fetched with the CSS instead of after it. --}}
    <link rel="preload" href="/fonts/inter-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
@endif
<link rel="preconnect" href="https://ddragon.leagueoflegends.com">
<link rel="preconnect" href="https://raw.communitydragon.org">
@if ($isHome)
    <script type="application/ld+json">{!! json_encode(\App\Seo\StructuredData::home($base, $locale), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endif
