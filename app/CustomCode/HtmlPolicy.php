<?php

declare(strict_types=1);

namespace App\CustomCode;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * The HTML allow-list of custom code (AC-009-01), on symfony/html-sanitizer.
 *
 * - Allowed elements keep the allowed attributes only.
 * - Dropped elements go with everything inside them.
 * - Any other element is removed but its content is kept (and sanitized in turn).
 *
 * Element and attribute names are lower case: the sanitizer lowers them, and the browser restores
 * the SVG ones (linearGradient, viewBox) when it parses the result.
 */
final class HtmlPolicy
{
    public const HTML_ELEMENTS = ['div', 'span', 'p', 'img', 'strong', 'em', 'b', 'i', 'small', 'br', 'hr', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'section', 'header', 'footer', 'figure', 'figcaption'];

    public const SVG_ELEMENTS = ['svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'text', 'tspan', 'defs', 'lineargradient', 'radialgradient', 'stop'];

    /** Removed with all their content. */
    public const DROPPED_ELEMENTS = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'portal',
        'form', 'input', 'button', 'select', 'option', 'textarea', 'link', 'meta', 'base', 'a', 'area', 'map',
        'template', 'slot', 'noscript', 'noembed', 'noframes', 'xmp', 'plaintext', 'title', 'head',
        'audio', 'video', 'source', 'track', 'picture', 'canvas', 'dialog',
        'math', 'foreignobject', 'use', 'image', 'animate', 'animatemotion', 'animatetransform', 'animatecolor', 'set',
        'filter', 'mask', 'clippath', 'pattern', 'marker', 'symbol', 'textpath', 'feimage',
    ];

    public const GLOBAL_ATTRIBUTES = ['class', 'id', 'title', 'style'];

    public const IMG_ATTRIBUTES = ['src', 'alt', 'width', 'height', 'loading'];

    /** Geometry and paint; nothing that holds a link (href, xlink:href) or an event. */
    public const SVG_ATTRIBUTES = [
        'viewbox', 'preserveaspectratio', 'xmlns', 'd', 'pathlength', 'points',
        'x', 'y', 'x1', 'y1', 'x2', 'y2', 'dx', 'dy', 'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy', 'width', 'height',
        'fill', 'fill-opacity', 'fill-rule', 'clip-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin',
        'stroke-dasharray', 'stroke-dashoffset', 'stroke-miterlimit', 'stroke-opacity', 'opacity', 'transform',
        'vector-effect', 'paint-order', 'visibility', 'display',
        'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'spreadmethod',
        'text-anchor', 'dominant-baseline', 'font-family', 'font-size', 'font-weight', 'letter-spacing', 'textlength', 'lengthadjust', 'rotate',
    ];

    /** aria-* and data-* are open-ended: the names present in the input are allowed one by one. */
    private const OPEN_ATTRIBUTE = '/^(?:aria|data)-[a-z0-9_.-]{1,50}$/';

    public function sanitize(string $html): string
    {
        return (new HtmlSanitizer($this->config(self::openAttributes($html))))->sanitize($html);
    }

    public static function isAllowedElement(string $tag): bool
    {
        return in_array($tag, self::HTML_ELEMENTS, true) || in_array($tag, self::SVG_ELEMENTS, true);
    }

    public static function isDroppedElement(string $tag): bool
    {
        return in_array($tag, self::DROPPED_ELEMENTS, true);
    }

    public static function isAllowedAttribute(string $tag, string $attribute): bool
    {
        return in_array($attribute, self::GLOBAL_ATTRIBUTES, true)
            || preg_match(self::OPEN_ATTRIBUTE, $attribute) === 1
            || ($tag === 'img' && in_array($attribute, self::IMG_ATTRIBUTES, true))
            || (in_array($tag, self::SVG_ELEMENTS, true) && in_array($attribute, self::SVG_ATTRIBUTES, true));
    }

    /** @param list<string> $openAttributes */
    private function config(array $openAttributes): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Block)
            ->allowMediaSchemes(['https', 'data'])
            ->allowMediaHosts(UrlPolicy::hosts())
            ->allowRelativeMedias(false)
            ->withAttributeSanitizer(new AttributeValueSanitizer)
            ->withMaxInputLength(-1);

        $global = [...self::GLOBAL_ATTRIBUTES, ...$openAttributes];
        foreach (self::HTML_ELEMENTS as $element) {
            $config = $config->allowElement($element, $element === 'img' ? [...$global, ...self::IMG_ATTRIBUTES] : $global);
        }
        foreach (self::SVG_ELEMENTS as $element) {
            $config = $config->allowElement($element, [...$global, ...self::SVG_ATTRIBUTES]);
        }
        foreach (self::DROPPED_ELEMENTS as $element) {
            $config = $config->dropElement($element);
        }

        return $config;
    }

    /** @return list<string> */
    private static function openAttributes(string $html): array
    {
        preg_match_all('/[\s"\'\/]((?:aria|data)-[A-Za-z0-9_.-]{1,50})\s*=/i', $html, $m);

        return array_values(array_unique(array_filter(
            array_map('strtolower', $m[1]),
            fn (string $name) => preg_match(self::OPEN_ATTRIBUTE, $name) === 1,
        )));
    }
}
