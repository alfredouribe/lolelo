<?php

declare(strict_types=1);

use App\Data\Enums\CodeSource;
use App\Data\Enums\DiagnosticSeverity;
use App\Data\Enums\Locale;
use App\Data\Enums\TemplateVariableType;
use App\Data\Fixtures\VariablesFixtures;
use App\Data\Riot\WidgetVariablesData;
use App\TemplateEngine\CompiledTemplate;
use App\TemplateEngine\Diagnostic;
use App\TemplateEngine\Docs;
use App\TemplateEngine\Filters;
use App\TemplateEngine\TemplateEngine;
use App\TemplateEngine\TemplateSyntaxException;
use App\TemplateEngine\Variables;
use Carbon\CarbonImmutable;

// specs/features/008-template-engine — everything the golden cases do not cover.

function compileErrors(string $template): array
{
    try {
        (new TemplateEngine)->compile($template);
    } catch (TemplateSyntaxException $e) {
        return $e->diagnostics;
    }

    return [];
}

it('whitelists exactly the WidgetVariablesData properties (BR-008-3)', function () {
    $properties = array_map(
        fn (ReflectionParameter $p) => $p->getName(),
        (new ReflectionMethod(WidgetVariablesData::class, '__construct'))->getParameters(),
    );

    expect(array_keys(Variables::FIELDS))->toBe($properties);
    foreach ((new ReflectionMethod(WidgetVariablesData::class, '__construct'))->getParameters() as $p) {
        expect(Variables::nullable($p->getName()))->toBe($p->allowsNull(), $p->getName());
    }
});

it('derives the booleans from the variables', function () {
    expect(Variables::values(VariablesFixtures::ranked()))->toMatchArray([
        'is_ranked' => true, 'has_division' => true, 'streak_win' => true, 'streak_loss' => false, 'has_session' => false,
    ]);
    expect(Variables::values(VariablesFixtures::master()))->toMatchArray([
        'is_ranked' => true, 'has_division' => false, 'streak_win' => false, 'streak_loss' => true,
    ]);
    expect(Variables::values(VariablesFixtures::unranked()))->toMatchArray([
        'is_ranked' => false, 'tier' => null, 'streak_win' => false, 'streak_loss' => false,
    ]);
});

it('has every message, reason and doc translated in es and en', function (string $locale) {
    $codes = ['UNKNOWN_VARIABLE', 'UNKNOWN_FILTER', 'BAD_FILTER_ARGUMENT', 'FILTER_TYPE_MISMATCH', 'UNCLOSED_BLOCK',
        'UNEXPECTED_CLOSE', 'MISMATCHED_CLOSE', 'ELSE_OUTSIDE_BLOCK', 'DUPLICATE_ELSE', 'TOO_DEEP', 'BLOCK_IN_TAG',
        'VARIABLE_NOT_ALLOWED_HERE', 'UNCLOSED_TAG', 'RAW_OUTPUT', 'SYNTAX_ERROR', 'TOO_LARGE'];
    foreach ($codes as $code) {
        expect(__("template.errors.{$code}", [], $locale))->not->toStartWith('template.');
    }
    foreach (['tag', 'attribute', 'unquoted', 'src', 'style', 'comment', 'raw', 'css'] as $reason) {
        expect(__("template.reasons.{$reason}", [], $locale))->not->toStartWith('template.');
    }

    $variables = Docs::variables($locale);
    expect($variables)->toHaveCount(count(Variables::names()));
    foreach ($variables as $doc) {
        expect($doc->description)->not->toStartWith('template.')->and($doc->example)->not->toBe('');
    }

    $filters = Docs::filters($locale);
    expect(array_map(fn ($f) => $f->name, $filters))->toBe(Filters::names());
    foreach ($filters as $doc) {
        expect($doc->description)->not->toStartWith('template.')->and($doc->example)->not->toStartWith('template.');
    }
})->with(['es', 'en']);

it('documents variable types for autocomplete (AC-008-10)', function () {
    $byName = collect(Docs::variables('es'))->keyBy('name');

    expect($byName['lp']->type)->toBe(TemplateVariableType::Number)
        ->and($byName['lp']->nullable)->toBeTrue()
        ->and($byName['icon_url']->type)->toBe(TemplateVariableType::Url)
        ->and($byName['updated_at']->type)->toBe(TemplateVariableType::Datetime)
        ->and($byName['is_ranked']->type)->toBe(TemplateVariableType::Boolean)
        ->and($byName['rank_label']->nullable)->toBeFalse();
    expect(collect(Docs::filters('en'))->firstWhere('name', 'percent')->signature)->toBe('percent:decimals?');
});

it('explains errors with the reason and suggestions', function () {
    [$unquoted] = compileErrors('<div class={{ lp }}></div>');
    expect($unquoted->message('es'))->toBe('No se puede usar una variable aquí: pon el valor del atributo entre comillas.');

    [$typo] = compileErrors('{{ rnak_label }}');
    expect($typo->message('es'))->toContain('¿Quisiste decir «rank_label»?')
        ->and($typo->message('en'))->toContain('Did you mean “rank_label”?');

    [$filter] = compileErrors('{{ winrate | precent }}');
    expect($filter->message('en'))->toContain('“percent”');

    [$block] = compileErrors('{{#if is_ranked}}');
    expect($block->message('es'))->toBe('Falta cerrar este {{#if}} con {{/if}}.');
});

it('turns diagnostics into the contract shapes', function () {
    [$d] = compileErrors("<b>\n  {{ lpp }}</b>");

    $data = $d->toData('es');
    expect($data->severity)->toBe(DiagnosticSeverity::Error)
        ->and($data->source)->toBe(CodeSource::Html)
        ->and([$data->line, $data->column, $data->code])->toBe([2, 3, 'UNKNOWN_VARIABLE'])
        ->and($data->message)->toBe('La variable «lpp» no existe. ¿Quisiste decir «lp»?')
        ->and($d->toBagMessage('es'))->toBe('L2:C3 La variable «lpp» no existe. ¿Quisiste decir «lp»?');
});

it('rejects variables in the CSS, with their position (AC-008-06)', function () {
    $diagnostics = (new TemplateEngine)->checkCss(".a { color: red; }\n.b { width: {{ lp }}px; } .c { x: {{ wins }} }");

    expect(array_map(fn (Diagnostic $d) => [$d->code, $d->line, $d->column, $d->source], $diagnostics))->toBe([
        ['VARIABLE_NOT_ALLOWED_HERE', 2, 13, CodeSource::Css],
        ['VARIABLE_NOT_ALLOWED_HERE', 2, 35, CodeSource::Css],
    ]);
    expect((new TemplateEngine)->checkCss('.a { color: red }'))->toBe([]);
});

it('refuses templates over 50 KB (AC-008-02)', function () {
    $errors = compileErrors(str_repeat('a', 50 * 1024 + 1));

    expect($errors)->toHaveCount(1)
        ->and($errors[0]->code)->toBe('TOO_LARGE')
        ->and($errors[0]->message('es'))->toBe('El código supera el máximo de 50 KB.');
    expect(compileErrors(str_repeat('a', 50 * 1024)))->toBe([]);
});

it('caps the number of reported errors', function () {
    expect(compileErrors(str_repeat('{{ lp + 1 }}', 80)))->toHaveCount(50);
});

it('serializes the compiled AST for widgets.compiled_ast (AC-008-08)', function () {
    $engine = new TemplateEngine;
    $compiled = $engine->compile('<b class="t-{{ tier | lower }}">{{#if is_ranked}}{{ lp }} LP{{else}}–{{/if}}</b>');
    $restored = CompiledTemplate::fromArray(json_decode(json_encode($compiled->toArray()), true));
    $now = CarbonImmutable::parse('2026-11-15T18:35:00Z');

    expect($compiled->toArray()['format'])->toBe(CompiledTemplate::FORMAT)
        ->and($engine->render($restored, VariablesFixtures::ranked(), Locale::Es, $now))
        ->toBe($engine->render($compiled, VariablesFixtures::ranked(), Locale::Es, $now))
        ->toBe('<b class="t-platinum">57 LP</b>');

    expect(fn () => CompiledTemplate::fromArray(['format' => 99, 'ast' => []]))->toThrow(InvalidArgumentException::class);
});

it('is deterministic (AC-008-07)', function () {
    $engine = new TemplateEngine;
    $template = $engine->compile('{{ rank_label }} · {{ winrate | percent:1 }} · {{ updated_at | time_ago }}');
    $now = CarbonImmutable::parse('2026-11-15T18:35:00Z');
    $first = $engine->render($template, VariablesFixtures::master(), Locale::En, $now);

    foreach (range(1, 5) as $_) {
        expect($engine->render($template, VariablesFixtures::master(), Locale::En, $now))->toBe($first);
    }
    expect($first)->toBe('Maestro · 53.1% · 5 min ago');
});

it('compiles and renders fast enough (AC-008-08)', function () {
    $block = <<<'HTML'
        <div class="card tier-{{ tier | lower }}" data-lp="{{ lp }}">
          <img src="{{ emblem_url }}" alt="{{ rank_label }}">
          {{#if is_ranked}}<strong>{{ rank_label | upper }}</strong> <span style="width: {{ winrate }}%">{{ lp | number }} LP</span>{{else}}<em>–</em>{{/if}}
          {{#if streak_win}}<b>{{ streak | abs }}W</b>{{/if}} <small>{{ updated_at | time_ago }}</small>
        </div>

        HTML;
    $html = str_repeat($block, intdiv(50 * 1024, strlen($block)));
    $engine = new TemplateEngine;
    $now = CarbonImmutable::parse('2026-11-15T18:35:00Z');
    $compile = [];
    $render = [];
    foreach (range(1, 15) as $_) {
        $t = hrtime(true);
        $template = $engine->compile($html);
        $compile[] = (hrtime(true) - $t) / 1e6;
        $t = hrtime(true);
        $engine->render($template, VariablesFixtures::ranked(), Locale::Es, $now);
        $render[] = (hrtime(true) - $t) / 1e6;
    }
    sort($compile);
    sort($render);

    // Medians against the spec targets; generous margin for shared CI runners.
    expect($compile[7])->toBeLessThan(50 * 1.5)
        ->and($render[7])->toBeLessThan(2 * 1.5);
})->group('perf');
