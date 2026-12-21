<?php

declare(strict_types=1);

namespace App\Http\Controllers\Render;

use App\Data\Enums\ErrorCode;
use App\Data\Shared\ErrorData;
use App\Http\Controllers\Controller;
use App\Render\ViewTracker;
use App\Render\WidgetRenderer;
use Illuminate\Http\JsonResponse;

/** render.data: WidgetRenderData for the poller, from Redis only when warm (AC-005-03/06/09). */
final class WidgetDataController extends Controller
{
    public function __invoke(string $token, WidgetRenderer $renderer, ViewTracker $views): JsonResponse
    {
        $snapshot = $renderer->snapshot($token);

        if ($snapshot === null) {
            return response()
                ->json(new ErrorData(ErrorCode::WidgetNotFound, 'Widget not found.', null), 404)
                ->header('Cache-Control', 'no-store');
        }

        $data = $renderer->render($snapshot);
        $views->touch($snapshot->widgetId);

        return response()->json($data)->header('Cache-Control', 'no-store');
    }
}
