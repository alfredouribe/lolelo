<?php

declare(strict_types=1);

namespace App\CustomCode;

use App\Data\Enums\DiagnosticSeverity;
use App\TemplateEngine\Diagnostic;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Tells the streamer what the sanitizer removed and where it was written (AC-009-04).
 *
 * symfony/html-sanitizer does not report what it drops, so this walks the tags the Scanner saw
 * in the same input and applies the same HtmlPolicy rules. It only explains: if it and the
 * sanitizer ever disagreed, the output would still be the sanitizer's.
 */
final class SanitizeReport
{
    /** Why a dropped element is not allowed (a key of template.reasons.removed_*). */
    private const ELEMENT_REASONS = [
        'script' => 'script', 'noscript' => 'script', 'template' => 'script', 'slot' => 'script',
        'iframe' => 'embed', 'frame' => 'embed', 'frameset' => 'embed', 'object' => 'embed', 'embed' => 'embed', 'applet' => 'embed', 'portal' => 'embed',
        'form' => 'form', 'input' => 'form', 'button' => 'form', 'select' => 'form', 'option' => 'form', 'textarea' => 'form', 'dialog' => 'form',
        'a' => 'link', 'area' => 'link', 'map' => 'link', 'link' => 'link', 'base' => 'link', 'meta' => 'link',
        'audio' => 'media', 'video' => 'media', 'source' => 'media', 'track' => 'media', 'picture' => 'media', 'canvas' => 'media',
        'style' => 'style',
    ];

    private const VOID = ['area', 'base', 'br', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr', 'col', 'param'];

    /**
     * @param  list<array<string, mixed>>  $elements  Scanner elements of $sentinels->html
     * @return list<Diagnostic>
     */
    public static function warnings(string $source, Sentinels $sentinels, array $elements): array
    {
        $warnings = [];
        $skip = null;
        $depth = 0;
        $values = new AttributeValueSanitizer;
        $config = new HtmlSanitizerConfig;

        foreach ($elements as $element) {
            $tag = (string) $element['tag'];

            // Inside a dropped element: everything goes with it, one warning is enough.
            if ($skip !== null) {
                if ($tag === $skip && $element['end']) {
                    $depth--;
                } elseif ($tag === $skip && ! $element['selfClosing']) {
                    $depth++;
                }
                if ($depth === 0) {
                    $skip = null;
                }

                continue;
            }

            if ($element['end'] || $tag === '') {
                continue;
            }

            $at = fn (int $offset) => SourcePosition::of($source, $sentinels->originalOffset($offset));

            if (HtmlPolicy::isDroppedElement($tag)) {
                [$line, $col] = $at((int) $element['at']);
                $warnings[] = self::warning('REMOVED_ELEMENT', $line, $col, ['tag' => $tag, 'reason' => 'removed_'.(self::ELEMENT_REASONS[$tag] ?? 'element')]);
                if (! $element['selfClosing'] && ! in_array($tag, self::VOID, true)) {
                    $skip = $tag;
                    $depth = 1;
                }

                continue;
            }

            if (! HtmlPolicy::isAllowedElement($tag)) {
                [$line, $col] = $at((int) $element['at']);
                $warnings[] = self::warning('REMOVED_TAG', $line, $col, ['tag' => $tag]);

                continue;
            }

            foreach ($element['attrs'] as $attribute) {
                $name = (string) $attribute['name'];
                if ($name === '') {
                    continue;
                }
                $value = html_entity_decode((string) ($attribute['value'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                [$line, $col] = $at((int) $attribute['at']);

                if (! HtmlPolicy::isAllowedAttribute($tag, $name)) {
                    $warnings[] = self::warning('REMOVED_ATTRIBUTE', $line, $col, ['attr' => $name, 'tag' => $tag, 'reason' => self::attributeReason($name)]);

                    continue;
                }

                if ($name === 'style') {
                    foreach ((new CssSanitizer)->declarations($value)->diagnostics as $diagnostic) {
                        $warnings[] = self::warning($diagnostic->code, $line, $col, $diagnostic->params);
                    }

                    continue;
                }

                if ($values->sanitizeAttribute($tag, $name, $value, $config) === null) {
                    $warnings[] = $name === 'src'
                        ? self::warning('REMOVED_URL', $line, $col, ['url' => mb_strimwidth($value, 0, 60, '…')])
                        : self::warning('REMOVED_ATTRIBUTE', $line, $col, ['attr' => $name, 'tag' => $tag, 'reason' => 'removed_link']);
                }
            }
        }

        return $warnings;
    }

    private static function attributeReason(string $name): string
    {
        return match (true) {
            str_starts_with($name, 'on') => 'removed_script',
            in_array($name, ['href', 'xlink:href', 'srcset', 'action', 'formaction', 'background', 'poster'], true) => 'removed_link',
            default => 'removed_attribute',
        };
    }

    /** @param array<string, string|int> $params */
    private static function warning(string $code, int $line, int $col, array $params = []): Diagnostic
    {
        return new Diagnostic($code, $line, $col, $params, DiagnosticSeverity::Warning);
    }
}
