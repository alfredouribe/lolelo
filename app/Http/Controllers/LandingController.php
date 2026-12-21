<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\Enums\Locale;
use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Landing\LandingPageData;
use App\Http\Presenters\WidgetPresenter;
use App\Stats\CachedStats;
use App\Stats\VariablesBuilder;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

/** home (AC-006-01): the landing, with the template showcase on static demo data. */
final class LandingController extends Controller
{
    public function __invoke(VariablesBuilder $builder): Response
    {
        $sample = CachedStats::fromArray([
            ...(array) config('landing.sample'),
            'fresh_until' => PHP_INT_MAX,
            'synced_at' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
        ]);

        return Inertia::render('Landing', new LandingPageData(
            platforms: WidgetPresenter::platforms(),
            defaultPlatform: Platform::LA1,
            templates: WidgetPresenter::templates(),
            sampleVariables: $builder->build($sample, Queue::RankedSolo, Locale::tryFrom(App::getLocale()) ?? Locale::Es),
        ));
    }
}
