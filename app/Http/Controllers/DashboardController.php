<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\Widgets\DashboardPageData;
use App\Http\Presenters\WidgetPresenter;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** GET /dashboard (AC-004-01..03). */
final class DashboardController extends Controller
{
    public function __invoke(Request $request, WidgetPresenter $presenter): Response
    {
        /** @var User $user */
        $user = $request->user();

        $widgets = $user->widgets()->with(['player', 'template'])->latest('updated_at')->get();

        return Inertia::render('Dashboard/Index', (new DashboardPageData(
            widgets: $widgets->map($presenter->summary(...))->values()->all(),
            limits: WidgetPresenter::limits($user),
        ))->toArray());
    }
}
