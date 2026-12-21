<?php

declare(strict_types=1);

use App\CustomCode\CompileCustomCode;
use App\CustomCode\CssSanitizer;
use App\CustomCode\CustomRenderCache;
use App\CustomCode\HtmlPolicy;
use App\CustomCode\UrlPolicy;
use App\Data\Enums\Locale;
use App\Data\Fixtures\VariablesFixtures;
use Carbon\CarbonImmutable;
use Masterminds\HTML5;
use Sabberworm\CSS\CSSList\CSSList;
use Sabberworm\CSS\CSSList\KeyFrame;
use Sabberworm\CSS\Parser;
use Sabberworm\CSS\RuleSet\DeclarationBlock;

/*
 * AC-009-15: every payload of tests/Fixtures/xss must come out neutralized. The output is
 * checked by an independent reading (an HTML5 parser, a CSS parser), not by the rules that
 * produced it.
 */

/** @return array<string, array{0: string}> */
function xssPayloads(string $prefix): array
{
    $payloads = [];
    foreach (glob(dirname(__DIR__, 2)."/Fixtures/xss/{$prefix}-*.txt") ?: [] as $file) {
        $blocks = preg_split('/\R%%%%\R/', rtrim((string) file_get_contents($file), "\r\n")) ?: [];
        foreach ($blocks as $index => $payload) {
            $payloads[basename($file, '.txt').' #'.($index + 1).' '.mb_strimwidth(preg_replace('/\s+/', ' ', $payload) ?? '', 0, 50, '…')] = [$payload];
        }
    }

    return $payloads;
}

/** Fails unless $css has no way to run code, load anything off UrlPolicy or leave #w. */
function assertSafeCss(string $css, bool $stylesheet): void
{
    expect($css)->not->toContain('</');

    $decoded = strtolower(CssSanitizer::decodeEscapes($css));
    foreach (['@import', '@font-face', '@namespace', '@charset', '@page', '@layer', 'expression(', 'javascript:', 'vbscript:', 'behavior', '-moz-binding', 'evil.com', 'position:fixed', 'paint(', 'element('] as $needle) {
        expect($decoded)->not->toContain($needle);
    }

    preg_match_all('/url\(\s*"([^"]*)"\s*\)/', $decoded, $m);
    expect(substr_count($decoded, 'url('))->toBe(count($m[1]));
    foreach ($m[1] as $url) {
        expect(UrlPolicy::allows($url))->toBeTrue("url({$url})");
    }

    if ($stylesheet) {
        $check = function (CSSList $list) use (&$check): void {
            foreach ($list->getContents() as $item) {
                if ($item instanceof DeclarationBlock) {
                    foreach ($item->getSelectors() as $selector) {
                        expect($selector->getSelector())->toStartWith('#w');
                    }
                } elseif ($item instanceof CSSList && ! $item instanceof KeyFrame) {
                    $check($item);
                }
            }
        };
        $check((new Parser($css))->parse());
    }
}

/** Fails unless $html, read by an HTML5 parser, holds only allowed elements and safe attributes. */
function assertSafeHtml(string $html): void
{
    expect(strtolower($html))->not->toMatch('/<\s*(script|style|iframe|object|embed|link|meta|base|form|a|math|foreignobject|use|animate|set|template|noscript|textarea|title)[\s>\/]/');

    $fragment = (new HTML5(['disable_html_ns' => true]))->loadHTMLFragment($html);
    $walk = function (DOMNode $node) use (&$walk): void {
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMComment) {
                test()->fail('Comment left in output');
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->localName ?? $child->nodeName);
            expect(HtmlPolicy::isAllowedElement($tag))->toBeTrue("element <{$tag}>");

            foreach ($child->attributes ?? [] as $attribute) {
                $name = strtolower($attribute->nodeName);
                $value = $attribute->nodeValue ?? '';
                expect($name)->not->toStartWith('on');
                expect(HtmlPolicy::isAllowedAttribute($tag, $name))->toBeTrue("attribute {$name} on <{$tag}>");
                expect(strtolower(CssSanitizer::decodeEscapes($value)))->not->toContain('javascript:');

                if ($name === 'src') {
                    expect(UrlPolicy::allows($value))->toBeTrue("src {$value}");
                } elseif ($name === 'style') {
                    assertSafeCss($value, false);
                } elseif (str_contains(strtolower($value), 'url(')) {
                    expect($value)->toMatch('/^\s*url\(\s*([\'"]?)#[\w-]+\1\s*\)/');
                }
            }
            $walk($child);
        }
    };
    $walk($fragment);

    // Stable: sanitizing the output again changes nothing (no mutation on re-parse, mXSS).
    expect((new HtmlPolicy)->sanitize($html))->toBe($html);
}

it('neutralizes the HTML payload when re-sanitizing render output (layer 2)', function (string $payload): void {
    assertSafeHtml((new HtmlPolicy)->sanitize($payload));
})->with(xssPayloads('html'));

it('neutralizes the HTML payload through the save pipeline and the render', function (string $payload): void {
    $compiled = (new CompileCustomCode)->handle($payload, '');

    if (! $compiled->ok()) {
        expect($compiled->errors())->not->toBeEmpty();

        return;
    }

    assertSafeHtml((string) preg_replace('/\{\{.*?\}\}/s', '', (string) $compiled->html));

    $rendered = (new CustomRenderCache)->html('w', 1, $compiled->template->toArray(), VariablesFixtures::ranked(), Locale::Es, CarbonImmutable::parse('2026-12-20T12:00:00Z'));
    assertSafeHtml($rendered);
})->with(xssPayloads('html'));

it('neutralizes the CSS payload', function (string $payload): void {
    $result = (new CssSanitizer)->stylesheet($payload);

    assertSafeCss($result->css, true);
})->with(xssPayloads('css'));

it('has at least 150 payloads (AC-009-15)', function (): void {
    expect(count(xssPayloads('html')) + count(xssPayloads('css')))->toBeGreaterThanOrEqual(150);
});

it('never throws and never lets a disallowed url( through on random CSS (fuzzing, fixed seed)', function (): void {
    mt_srand(20261221);
    $vocabulary = [
        'a', 'body', 'html', ':root', '.x', '#w', '*', '{', '}', '{', '}', ':', ';', ';', ',', ' ', ' ', "\n", '(', ')', '"', "'", '\\', '\\75', '\\72 ', '\\6c', '\\0',
        'url(', 'url(', 'URL(', 'image-set(', 'expression(', 'e\\78pression(', 'javascript:', 'https://evil.com/x.png', 'https://ddragon.leagueoflegends.com/a.png',
        'data:image/png;base64,AAAA', 'data:image/svg+xml;base64,AAAA', '@import', '@media', '@supports', '@keyframes', '@font-face', '@layer', '@page', '@\\69mport',
        '/*', '*/', '!important', '<', '/', '</style>', 'position', 'fixed', 'color', 'background', 'red', '10px', '-moz-binding', 'behavior', '--v', 'var(--v)',
    ];

    for ($i = 0; $i < 1000; $i++) {
        $css = '';
        $length = mt_rand(1, 60);
        for ($j = 0; $j < $length; $j++) {
            $css .= $vocabulary[mt_rand(0, count($vocabulary) - 1)];
        }

        $result = (new CssSanitizer)->stylesheet($css);
        assertSafeCss($result->css, true);
        assertSafeCss((new CssSanitizer)->declarations($css)->css, false);
    }
});
