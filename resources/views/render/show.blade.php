{{-- Public widget page (render domain, feature 005). No session, no Inertia, no inline styles (CSP). --}}
<!DOCTYPE html>
<html lang="{{ $data->config->locale->value }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>Widget</title>
        {{ Vite::useHotFile(public_path('render.hot'))->useBuildDirectory('build-render')->withEntryPoints(['resources/js/render/main.tsx']) }}
    </head>
    <body>
        <div id="widget"></div>
        <script id="widget-data" type="application/json">{!! $json !!}</script>
    </body>
</html>
