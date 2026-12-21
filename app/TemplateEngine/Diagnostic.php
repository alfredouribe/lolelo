<?php

declare(strict_types=1);

namespace App\TemplateEngine;

use App\Data\CustomCode\CodeDiagnosticData;
use App\Data\Enums\CodeSource;
use App\Data\Enums\DiagnosticSeverity;

/** A positioned compile error or warning; translated only when turned into a DTO. */
final readonly class Diagnostic
{
    /** @param array<string, string|int> $params */
    public function __construct(
        public string $code,
        public int $line,
        public int $column,
        public array $params = [],
        public DiagnosticSeverity $severity = DiagnosticSeverity::Error,
        public CodeSource $source = CodeSource::Html,
    ) {}

    public function message(?string $locale = null): string
    {
        $key = isset($this->params['suggestion']) ? "template.errors.{$this->code}_suggest" : "template.errors.{$this->code}";
        $params = $this->params;
        if (isset($params['reason'])) {
            $params['reason'] = __("template.reasons.{$params['reason']}", [], $locale);
        }

        return __($key, $params, $locale);
    }

    public function toData(?string $locale = null): CodeDiagnosticData
    {
        return new CodeDiagnosticData(
            severity: $this->severity,
            source: $this->source,
            line: $this->line,
            column: $this->column,
            code: $this->code,
            message: $this->message($locale),
        );
    }

    /** "L12:C5 message", the format of the 422 bag (contract WidgetUpsertData). */
    public function toBagMessage(?string $locale = null): string
    {
        return "L{$this->line}:C{$this->column} {$this->message($locale)}";
    }
}
