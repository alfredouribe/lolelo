<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\CustomCode\CodeRevisionData;
use App\Http\Presenters\WidgetPresenter;
use App\Models\Widget;
use App\Models\WidgetCodeRevision;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/** GET /widgets/{widget}/revisions/{revision} (widgets.revisions.show, AC-007-14). Not yours → 404. */
final class WidgetRevisionController extends Controller
{
    public function __invoke(Widget $widget, WidgetCodeRevision $revision): JsonResponse
    {
        Gate::authorize('manage', $widget);
        abort_if($revision->widget_id !== $widget->id, 404);

        return response()->json(new CodeRevisionData(
            id: $revision->id,
            createdAt: (string) WidgetPresenter::iso($revision->created_at),
            html: $revision->custom_html,
            css: $revision->custom_css,
        ));
    }
}
