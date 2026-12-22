{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach (['es', 'en'] as $lang)
    <url>
        <loc>{{ $base }}/?lang={{ $lang }}</loc>
        <xhtml:link rel="alternate" hreflang="es" href="{{ $base }}/?lang=es"/>
        <xhtml:link rel="alternate" hreflang="en" href="{{ $base }}/?lang=en"/>
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $base }}/"/>
        <lastmod>{{ $updated }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>1.0</priority>
    </url>
@endforeach
@foreach (['/legal/terms', '/legal/privacy'] as $path)
    <url>
        <loc>{{ $base }}{{ $path }}</loc>
        <lastmod>{{ $updated }}</lastmod>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>
@endforeach
</urlset>
