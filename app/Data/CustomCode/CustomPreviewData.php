<?php

declare(strict_types=1);

namespace App\Data\CustomCode;

use App\Data\Riot\WidgetVariablesData;
use Spatie\LaravelData\Data;

/**
 * CR-004: answer of widgets.preview. With compile errors: 200, html and css null, the errors in
 * diagnostics (a preview is not a save). html is already rendered and sanitized (009).
 */
final class CustomPreviewData extends Data
{
    public function __construct(
        public ?string $html,
        public ?string $css,
        /** @var list<CodeDiagnosticData> */
        public array $diagnostics,
        public WidgetVariablesData $variables,
    ) {}
}
