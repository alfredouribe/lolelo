<?php

declare(strict_types=1);

use App\Data\Enums\Locale;
use App\Data\Fixtures\VariablesFixtures;
use App\TemplateEngine\Diagnostic;
use App\TemplateEngine\TemplateEngine;
use App\TemplateEngine\TemplateSyntaxException;
use Carbon\CarbonImmutable;

/*
 * Golden cases of spec 008 (AC-008-07): tests/Fixtures/template-engine/*.json.
 * Each case: template + variables fixture (+ overrides) + locale + serverTime → html, or errors.
 */
function goldenCases(): array
{
    $cases = [];
    foreach (glob(dirname(__DIR__, 2).'/Fixtures/template-engine/*.json') ?: [] as $file) {
        foreach (json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) as $case) {
            $cases[basename($file, '.json').' › '.$case['name']] = [$case];
        }
    }

    return $cases;
}

it('passes the golden case', function (array $case) {
    $variables = VariablesFixtures::{$case['variables']}();
    foreach ($case['overrides'] ?? [] as $key => $value) {
        $variables->{$key} = $value;
    }
    $engine = new TemplateEngine;

    if (isset($case['errors'])) {
        try {
            $engine->compile($case['template']);
            $this->fail('Expected compile errors');
        } catch (TemplateSyntaxException $e) {
            $found = array_map(fn (Diagnostic $d) => ['code' => $d->code, 'line' => $d->line, 'column' => $d->column], $e->diagnostics);
            expect($found)->toBe($case['errors']);
        }

        return;
    }

    $html = $engine->render(
        $engine->compile($case['template']),
        $variables,
        Locale::from($case['locale']),
        CarbonImmutable::parse($case['serverTime']),
    );

    expect($html)->toBe($case['html']);
})->with(goldenCases());

it('has at least 60 golden cases', function () {
    expect(count(goldenCases()))->toBeGreaterThanOrEqual(60);
});
