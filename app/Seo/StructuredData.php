<?php

declare(strict_types=1);

namespace App\Seo;

/**
 * CR-011: schema.org JSON-LD for the landing (search engines and LLM crawlers). Server-side, in the
 * current locale; the FAQ is the landing's own (lang/{es,en}/landing.php `faq`).
 */
final class StructuredData
{
    /** @return array<string, mixed> */
    public static function home(string $base, string $locale): array
    {
        $name = (string) config('app.name');
        $url = $base.'/';
        $logo = $base.'/assets/images/png/icono-app.png';

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite',
                    '@id' => $url.'#website',
                    'name' => $name,
                    'url' => $url,
                    'inLanguage' => ['es', 'en'],
                    'publisher' => ['@id' => $url.'#organization'],
                ],
                [
                    '@type' => 'Organization',
                    '@id' => $url.'#organization',
                    'name' => $name,
                    'url' => $url,
                    'logo' => $logo,
                    'slogan' => 'Your rank. Your style.',
                ],
                [
                    '@type' => 'WebApplication',
                    '@id' => $url.'#app',
                    'name' => $name,
                    'url' => $url,
                    'description' => __('landing.app_description'),
                    'applicationCategory' => 'MultimediaApplication',
                    'operatingSystem' => 'Web',
                    'browserRequirements' => 'OBS Studio or Streamlabs browser source',
                    'inLanguage' => $locale,
                    'image' => $base.'/og.png',
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
                    'publisher' => ['@id' => $url.'#organization'],
                ],
                [
                    '@type' => 'FAQPage',
                    '@id' => $url.'#faq',
                    'inLanguage' => $locale,
                    'mainEntity' => array_map(fn (array $qa): array => [
                        '@type' => 'Question',
                        'name' => $qa[0],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => str_replace(':app', $name, $qa[1])],
                    ], (array) __('landing.faq')),
                ],
            ],
        ];
    }
}
