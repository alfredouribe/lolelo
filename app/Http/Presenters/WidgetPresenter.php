<?php

declare(strict_types=1);

namespace App\Http\Presenters;

use App\Data\Enums\FontFamily;
use App\Data\Enums\Locale;
use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use App\Data\Enums\TextAlign;
use App\Data\Enums\WidgetField;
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
use App\Support\Widgets\PublicToken;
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
            templateSlug: $widget->template?->templateSlug(),
            player: $this->players->data($widget->player),
            queue: $widget->queue,
            config: $widget->config,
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
        );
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

    private static function iso(?Carbon $at): ?string
    {
        return $at?->utc()->format('Y-m-d\TH:i:s\Z');
    }
}
