# {{ config('app.name') }}: public pages are open to search engines and AI crawlers (CR-011).
User-agent: *
Allow: /
@foreach ($private as $path)
Disallow: {{ $path }}
@endforeach

@foreach ($crawlers as $crawler)
User-agent: {{ $crawler }}
Allow: /
@foreach ($private as $path)
Disallow: {{ $path }}
@endforeach

@endforeach
Sitemap: {{ $base }}/sitemap.xml
