<?php

declare(strict_types=1);

namespace App\CustomCode;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Values of the attributes HtmlPolicy lets through (AC-009-02/03): img src goes through
 * UrlPolicy, style through CssSanitizer, and any other value may only point inside the SVG
 * ("url(#gradient)"), never load something.
 */
final class AttributeValueSanitizer implements AttributeSanitizerInterface
{
    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return null;
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        if ($attribute === 'src') {
            return $element === 'img' && UrlPolicy::allows($value) ? trim($value) : null;
        }

        if ($attribute === 'style') {
            $css = (new CssSanitizer)->declarations($value)->css;

            return $css !== '' ? $css : null;
        }

        $decoded = strtolower(CssSanitizer::decodeEscapes($value));
        if (str_contains($decoded, 'javascript:') || str_contains($decoded, 'vbscript:')) {
            return null;
        }

        if (str_contains($decoded, 'url(')) {
            return preg_match('/^\s*url\(\s*([\'"]?)#[A-Za-z_][\w-]*\1\s*\)(?:\s+[#\w]+)?\s*$/', $value) === 1 ? $value : null;
        }

        return $value;
    }
}
