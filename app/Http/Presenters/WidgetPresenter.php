<?php

declare(strict_types=1);

namespace App\Http\Presenters;

use App\CustomCode\CodeStarters;
use App\Data\CustomCode\CodeRevisionSummaryData;
use App\Data\Enums\FontFamily;
use App\Data\Enums\Locale;
use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use App\Data\Enums\TextAlign;
use App\Data\Enums\WidgetField;
use App\Data\Enums\WidgetMode;
use App\Data\Enums\WidgetSize;
use App\Data\Shared\LimitsData;
use App\Data\Shared\PlatformOptionData;
use App\Data\Widgets\TemplateSummaryData;
use App\Data\Widgets\WidgetDetailData;
use App\Data\Widgets\WidgetFormPageData;
use App\Data\Widgets\WidgetOptionsData;
use App\Data\Widgets\WidgetSummaryData;
use App\Models\Template;
use App\Models\User;
use App\Models\Widget;
use App\Models\WidgetCodeRevision;
use App\Support\Widgets\PublicToken;
use App\TemplateEngine\Docs;
use Illuminate\Support\Carbon;

/** Widget models → contract DTOs for the owner's dashboard and editor. */
final class WidgetPresenter
{
    public function __construct(private readonly PlayerPresenter $players) {}

    public function summary(Widget $widget): WidgetSummaryData
    {
        return new WidgetSummaryData(
            id: $widget->id,
            name: $widget->name,
            mode: self::mode($widget),
            templateSlug: $widget->template?->templateSlug(),
            templateName: $widget->template?->name,
            player: $this->players->data($widget->player),
            queue: $widget->queue,
            isActive: $widget->is_active,
            publicUrl: PublicToken::url($widget->public_token),
            lastViewedAt: self::iso($widget->last_viewed_at),
            updatedAt: (string) self::iso($widget->updated_at),
        );
    }

    public function detail(Widget $widget): WidgetDetailData
    {
        return new WidgetDetailData(
            id: $widget->id,
            name: $widget->name,
            mode: self::mode($widget),
            templateSlug: $widget->template?->templateSlug(),
            player: $this->players->data($widget->player),
            queue: $widget->queue,
            config: $widget->config,
            customHtml: $widget->custom_html,
            customCss: $widget->custom_css,
            codeRevision: $widget->code_revision,
            isActive: $widget->is_active,
            publicUrl: PublicToken::url($widget->public_token),
            createdAt: (string) self::iso($widget->created_at),
            updatedAt: (string) self::iso($widget->updated_at),
        );
    }

    public function formPage(User $user, ?Widget $widget): WidgetFormPageData
    {
        return new WidgetFormPageData(
            widget: $widget !== null ? $this->detail($widget) : null,
            templates: self::templates(),
            platforms: self::platforms(),
            defaultPlatform: Platform::LA1,
            options: new WidgetOptionsData(
                queues: Queue::cases(),
                fields: WidgetField::cases(),
                fonts: FontFamily::cases(),
                sizes: WidgetSize::cases(),
                aligns: TextAlign::cases(),
                locales: Locale::cases(),
            ),
            limits: self::limits($user),
            customCodeEnabled: (bool) config('custom_code.enabled'),
            starters: CodeStarters::all(),
            revisions: $widget !== null ? self::revisions($widget) : [],
            templateVariables: Docs::variables(),
            templateFilters: Docs::filters(),
        );
    }

    /**
     * The "Versiones" panel (AC-007-14): newest first, without the code.
     *
     * @return list<CodeRevisionSummaryData>
     */
    public static function revisions(Widget $widget): array
    {
        return $widget->codeRevisions()
            ->orderByDesc('id')
            ->limit(WidgetCodeRevision::KEEP)
            ->get(['id', 'widget_id', 'size_bytes', 'created_at'])
            ->map(fn (WidgetCodeRevision $revision) => new CodeRevisionSummaryData(
                id: $revision->id,
                createdAt: (string) self::iso($revision->created_at),
                sizeBytes: $revision->size_bytes,
            ))
            ->values()
            ->all();
    }

    private static function mode(Widget $widget): WidgetMode
    {
        return $widget->isCustom() ? WidgetMode::Custom : WidgetMode::Template;
    }

    public static function limits(User $user): LimitsData
    {
        return new LimitsData(maxWidgets: Widget::MAX_PER_USER, widgetsCount: $user->widgets()->count());
    }

    /** @return list<PlatformOptionData> */
    public static function platforms(): array
    {
        return array_map(
            fn (Platform $p) => new PlatformOptionData(value: $p, label: __("riot.platforms.{$p->value}"), region: $p->region()),
            Platform::cases(),
        );
    }

    /**
     * System templates, in TemplateSlug order.
     *
     * @return list<TemplateSummaryData>
     */
    public static function templates(): array
    {
        $bySlug = Template::query()->where('is_system', true)->get()->keyBy('slug');

        $templates = [];
        foreach (TemplateSlug::cases() as $slug) {
            $t = $bySlug->get($slug->value);
            if ($t instanceof Template) {
                $templates[] = new TemplateSummaryData(
                    slug: $slug,
                    name: $t->name,
                    description: $t->description,
                    version: $t->version,
                    defaultConfig: $t->default_config,
                );
            }
        }

        return $templates;
    }

    public static function iso(?Carbon $at): ?string
    {
        return $at?->utc()->format('Y-m-d\TH:i:s\Z');
    }
}
