<?php

declare(strict_types=1);

use App\CustomCode\CompileCustomCode;
use App\CustomCode\CssSanitizer;
use App\CustomCode\HtmlPolicy;
use App\CustomCode\UrlPolicy;
use App\Data\Enums\CodeSource;
use App\Data\Enums\DiagnosticSeverity;
use App\TemplateEngine\Diagnostic;

/*
 * One rule at a time, spec 009 AC-009-01..10. The payload corpus (XssCorpusTest) covers attacks;
 * this covers what legitimate widgets need to keep working.
 */

function sanitizeHtml(string $html): string
{
    return (new HtmlPolicy)->sanitize($html);
}

/** @return list<array{0: string, 1: int, 2: int}> [code, line, column] */
function diagnosticsOf(array $diagnostics): array
{
    return array_map(fn (Diagnostic $d) => [$d->code, $d->line, $d->column], $diagnostics);
}

// ------------------------------------------------------------------ HTML (AC-009-01)

it('keeps the allowed elements and attributes', function (): void {
    $html = '<section class="a" id="b" title="c" aria-label="d" data-tier="e"><h1>T</h1><p><strong>s</strong><em>e</em><b>b</b><i>i</i><small>m</small></p><ul><li>1</li></ul><ol><li>2</li></ol><br /><hr /><figure><figcaption>f</figcaption></figure><header>h</header><footer>f</footer></section>';

    expect(sanitizeHtml($html))->toBe($html);
});

it('keeps inline SVG with geometry and paint, gradients included', function (): void {
    $out = sanitizeHtml('<svg viewBox="0 0 10 10" width="20"><defs><linearGradient id="g" x1="0" x2="1"><stop offset="0" stop-color="#fff"/></linearGradient></defs><g transform="rotate(45)"><path d="M0 0L10 10" stroke="#000" stroke-width="2"/><circle cx="5" cy="5" r="2" fill="url(#g)"/><text x="1" y="9" text-anchor="start">LP</text></g></svg>');

    expect($out)->toContain('<svg viewbox="0 0 10 10" width="20">')
        ->toContain('<lineargradient id="g" x1="0" x2="1">')
        ->toContain('<circle cx="5" cy="5" r="2" fill="url(#g)">')
        ->toContain('<text x="1" y="9" text-anchor="start">LP</text>');
});

it('drops dangerous elements with their content and keeps the content of unknown ones', function (): void {
    expect(sanitizeHtml('<div>a<script>x</script><a href="https://x.y">link</a><form><b>f</b></form>b</div>'))->toBe('<div>ab</div>')
        ->and(sanitizeHtml('<article><span>kept</span></article>'))->toBe('<span>kept</span>')
        ->and(sanitizeHtml('<div>a<!-- note -->b</div>'))->toBe('<div>ab</div>');
});

it('drops event handlers, links and unknown attributes', function (): void {
    expect(sanitizeHtml('<div onclick="x" href="y" tabindex="1" class="k">t</div>'))->toBe('<div class="k">t</div>')
        ->and(sanitizeHtml('<svg><rect xlink:href="#a" fill="url(https://x.y/a#b)" width="1"/></svg>'))->toBe('<svg><rect width="1"></rect></svg>');
});

// ------------------------------------------------------------------ URLs (AC-009-02)

it('allows only Riot image hosts and small raster data URLs', function (string $url, bool $allowed): void {
    expect(UrlPolicy::allows($url))->toBe($allowed);
})->with([
    ['https://ddragon.leagueoflegends.com/cdn/16.22.1/img/profileicon/1.png', true],
    ['https://raw.communitydragon.org/latest/a.png', true],
    ['data:image/png;base64,iVBORw0KGgo=', true],
    ['data:image/webp;base64,UklGRg==', true],
    ['data:image/svg+xml;base64,PHN2Zz4=', false],
    ['data:image/png,raw', false],
    ['http://ddragon.leagueoflegends.com/a.png', false],
    ['https://ddragon.leagueoflegends.com.evil.com/a.png', false],
    ['https://user@ddragon.leagueoflegends.com/a.png', false],
    ['https://ddragon.leagueoflegends.com:444/a.png', false],
    ['https://ddragon.leagueoflegends.com', false],
    ['//ddragon.leagueoflegends.com/a.png', false],
    ['/a.png', false],
    ['javascript:alert(1)', false],
]);

it('drops data URLs over 32 KB', function (): void {
    $url = 'data:image/png;base64,'.str_repeat('A', UrlPolicy::MAX_DATA_URL_BYTES);

    expect(UrlPolicy::allows($url))->toBeFalse()
        ->and(sanitizeHtml('<img src="'.$url.'" alt="x">'))->toBe('<img alt="x" />');
});

// ------------------------------------------------------------------ CSS (AC-009-03, 05..09)

it('sanitizes style attributes as declarations', function (): void {
    expect(sanitizeHtml('<div style="color: red; position: fixed; background: url(https://evil.com/a.png); width: 50%">x</div>'))
        ->toBe('<div style="color:red;position:absolute;width:50%">x</div>');
});

it('scopes selectors under #w', function (string $selector, ?string $scoped): void {
    expect(CssSanitizer::scope($selector))->toBe($scoped);
})->with([
    ['.card', '#w .card'],
    ['div > span:hover', '#w div > span:hover'],
    ['*', '#w *'],
    ['html', '#w'],
    ['body .card', '#w .card'],
    ['html body .card', '#w .card'],
    [':root', '#w'],
    ['body.dark .x', '#w.dark .x'],
    ['.a:is(.b, .c)', '#w .a:is(.b, .c)'],
    ['p body', null],
    ['.x :root', null],
    [':not(html) .x', null],
    ['.html-like', '#w .html-like'],
    ['[data-body]', '#w [data-body]'],
]);

it('keeps @media, @supports and @keyframes and drops other at-rules with a warning', function (): void {
    $css = "@import 'a.css';\n@media (max-width: 600px) { .a { color: red } }\n@supports (display: grid) { .b { display: grid } }\n@keyframes spin { to { transform: rotate(360deg) } }\n@font-face { font-family: X; src: url(x.woff) }\n@layer base { .c { color: blue } }";
    $result = (new CssSanitizer)->stylesheet($css);

    expect($result->css)->toBe('@media (max-width: 600px){#w .a{color:red}}@supports (display: grid){#w .b{display:grid}}@keyframes spin{to{transform:rotate(360deg)}}')
        ->and(diagnosticsOf($result->diagnostics))->toBe([
            ['CSS_REMOVED_AT_RULE', 1, 1],
            ['CSS_REMOVED_AT_RULE', 5, 1],
            ['CSS_REMOVED_AT_RULE', 6, 1],
        ]);
});

it('removes forbidden declarations with their position and turns fixed into absolute', function (): void {
    $css = ".a {\n  color: red;\n  width: expression(alert(1));\n  background: url(https://evil.com/a.png);\n  position: fixed;\n  background-image: url(https://ddragon.leagueoflegends.com/a.png);\n}";
    $result = (new CssSanitizer)->stylesheet($css);

    expect($result->css)->toBe('#w .a{color:red;position:absolute;background-image:url("https://ddragon.leagueoflegends.com/a.png")}')
        ->and(diagnosticsOf($result->diagnostics))->toBe([
            ['CSS_REMOVED_DECLARATION', 3, 3],
            ['CSS_REMOVED_DECLARATION', 4, 3],
            ['CSS_POSITION_FIXED', 5, 3],
        ])
        ->and($result->diagnostics[0]->message('es'))->toBe('Se eliminó «width»: no se permite JavaScript en el CSS.');
});

it('keeps any font family in the text (only the self-hosted ones can load) (AC-009-07)', function (): void {
    expect((new CssSanitizer)->stylesheet('.a { font-family: "Bebas Neue", Inter, "Comic Sans MS", sans-serif }')->css)
        ->toBe('#w .a{font-family:"Bebas Neue",Inter,"Comic Sans MS",sans-serif}');
});

it('keeps custom properties', function (): void {
    expect((new CssSanitizer)->stylesheet(':root { --accent: #c89b3c } .a { color: var(--accent) }')->css)
        ->toBe('#w{--accent:#c89b3c}#w .a{color:var(--accent)}');
});

it('cannot close the style element', function (): void {
    expect((new CssSanitizer)->stylesheet('.a::after { content: "</style><script>" }')->css)
        ->toBe('#w .a::after{content:"<\/style><script>"}');
});

it('rejects CSS over the limits (AC-009-09)', function (string $css, string $code): void {
    $result = (new CssSanitizer)->stylesheet($css);

    expect(array_map(fn (Diagnostic $d) => [$d->code, $d->severity], $result->diagnostics))->toContain([$code, DiagnosticSeverity::Error]);
})->with([
    'size' => [str_repeat('.a{}', 13 * 1024), 'TOO_LARGE'],
    'rules' => [str_repeat('.a{color:red}', CssSanitizer::MAX_RULES + 1), 'CSS_TOO_MANY_RULES'],
    'keyframes' => [str_repeat('@keyframes k{to{opacity:1}}', CssSanitizer::MAX_KEYFRAMES + 1), 'CSS_TOO_MANY_KEYFRAMES'],
]);

// ------------------------------------------------------------------ save pipeline (AC-009-04, 10)

it('keeps every kind of marker through sanitization', function (): void {
    $html = '<div class="card {{ tier | lower }}" title="{{ rank_label }}" data-lp="{{ lp }}" style="width: {{ winrate }}%; opacity: {{ winrate | percent }}">'
        .'{{#if is_ranked}}<img src="{{ emblem_url }}" alt="{{ rank_label }}">{{ lp | number }} LP{{else}}{{ rank_label }}{{/if}}{{! note }}</div>';
    $result = (new CompileCustomCode)->handle($html, '');

    expect($result->ok())->toBeTrue()
        ->and($result->diagnostics)->toBe([])
        ->and($result->html)->toBe('<div class="card {{ tier | lower }}" title="{{ rank_label }}" data-lp="{{ lp }}" style="width:{{ winrate }}%;opacity:{{ winrate | percent }}">'
            .'{{#if is_ranked}}<img src="{{ emblem_url }}" alt="{{ rank_label }}" />{{ lp | number }} LP{{else}}{{ rank_label }}{{/if}}</div>');
});

it('places warnings at the line and column of the original template, markers included', function (): void {
    $html = "<div class=\"{{ tier }}\" onclick=\"x\">\n  {{ rank_label | upper }} <script>1</script>\n  <span style=\"position: fixed\">{{ lp }}</span><marquee>m</marquee>\n</div>";
    $result = (new CompileCustomCode)->handle($html, '');

    expect($result->ok())->toBeTrue()
        ->and(diagnosticsOf($result->warnings()))->toBe([
            ['REMOVED_ATTRIBUTE', 1, 25],
            ['REMOVED_ELEMENT', 2, 28],
            ['CSS_POSITION_FIXED', 3, 9],
            ['REMOVED_TAG', 3, 48],
        ])
        ->and($result->warnings()[0]->message('es'))->toBe('Se eliminó el atributo «onclick» de <div>: no se permite JavaScript.')
        ->and($result->warnings()[1]->message('en'))->toBe('<script> was removed with all its content: JavaScript is not allowed.');
});

it('warns about a variable removed with its element', function (): void {
    $result = (new CompileCustomCode)->handle("<div>\n<a href=\"#\">{{ lp }}</a></div>", '');

    expect($result->ok())->toBeTrue()
        ->and(diagnosticsOf($result->warnings()))->toBe([['REMOVED_ELEMENT', 2, 1], ['REMOVED_MARKER', 2, 13]])
        ->and($result->html)->toBe("<div>\n</div>");
});

it('refuses a block left inside a removed element', function (): void {
    $result = (new CompileCustomCode)->handle('<div><form>{{#if is_ranked}}</form>x{{/if}}</div>', '');

    expect($result->ok())->toBeFalse()
        ->and($result->html)->toBeNull()
        ->and(array_column(diagnosticsOf($result->errors()), 0))->toContain('BLOCK_REMOVED');
});

it('refuses HTML nested deeper than 32 levels (AC-009-09)', function (): void {
    $html = str_repeat('<div>', 33).'x'.str_repeat('</div>', 33);

    expect((new CompileCustomCode)->handle($html, '')->errors()[0]->code ?? null)->toBe('TOO_DEEP_DOM')
        ->and((new CompileCustomCode)->handle(str_repeat('<div>', 32).'x'.str_repeat('</div>', 32), '')->ok())->toBeTrue();
});

it('returns template errors and CSS diagnostics together, and saves nothing', function (): void {
    $result = (new CompileCustomCode)->handle('<div>{{ lpp }}</div>', ".a { color: {{ lp }} }\n@import 'x';");

    expect($result->ok())->toBeFalse()
        ->and($result->css)->toBeNull()
        ->and(array_map(fn (Diagnostic $d) => [$d->code, $d->source, $d->severity], $result->diagnostics))->toBe([
            ['UNKNOWN_VARIABLE', CodeSource::Html, DiagnosticSeverity::Error],
            ['VARIABLE_NOT_ALLOWED_HERE', CodeSource::Css, DiagnosticSeverity::Error],
            ['CSS_REMOVED_AT_RULE', CodeSource::Css, DiagnosticSeverity::Warning],
        ]);
});

it('still refuses to save when the error is past the 50-diagnostic cap', function (): void {
    $html = str_repeat('<div onclick="x">a</div>', 60).'<form>{{#if is_ranked}}</form>{{/if}}';
    $result = (new CompileCustomCode)->handle($html, '');

    expect($result->diagnostics)->toHaveCount(CompileCustomCode::MAX_DIAGNOSTICS)
        ->and($result->ok())->toBeFalse();
});

it('compiles the stored template to the same output as the original when nothing was removed', function (): void {
    $html = '<div class="w">{{#if is_ranked}}{{ rank_label }} · {{ lp }} LP{{else}}—{{/if}}</div>';

    expect((new CompileCustomCode)->handle($html, '')->html)->toBe($html);
});
