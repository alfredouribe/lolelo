<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use App\Data\CustomCode\CodeRevisionSummaryData;
use App\Data\CustomCode\CodeStarterData;
use App\Data\CustomCode\TemplateFilterDocData;
use App\Data\CustomCode\TemplateVariableDocData;
use App\Data\Enums\Platform;
use App\Data\Shared\LimitsData;
use App\Data\Shared\PlatformOptionData;
use Spatie\LaravelData\Data;

/** Props for Inertia pages `Widgets/Create` (widget = null) and `Widgets/Edit`. */
final class WidgetFormPageData extends Data
{
    public function __construct(
        public ?WidgetDetailData $widget,
        /** @var list<TemplateSummaryData> */
        public array $templates,
        /** @var list<PlatformOptionData> */
        public array $platforms,
        /** Preselected in the player search when creating (LA1). */
        public Platform $defaultPlatform,
        public WidgetOptionsData $options,
        public LimitsData $limits,
        /** CR-004: global kill switch of the code mode (AC-007-02). */
        public bool $customCodeEnabled,
        /** @var list<CodeStarterData> */
        public array $starters,
        /** @var list<CodeRevisionSummaryData> newest first */
        public array $revisions,
        /** @var list<TemplateVariableDocData> */
        public array $templateVariables,
        /** @var list<TemplateFilterDocData> */
        public array $templateFilters,
    ) {}
}
