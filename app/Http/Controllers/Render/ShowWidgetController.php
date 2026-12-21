<?php

declare(strict_types=1);

namespace App\Http\Controllers\Render;

use App\Http\Controllers\Controller;
use App\Render\ViewTracker;
use App\Render\WidgetRenderer;
use Illuminate\Http\Response;

/** render.show: minimal HTML with the first payload embedded, no extra fetch (AC-005-01/06). */
final class ShowWidgetController extends Controller
{
    /** Transparent 404 page without the bundle (AC-005-06). */
    public const NOT_FOUND_HTML = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>404</title></head><body></body></html>';

    public function __invoke(string $token, WidgetRenderer $renderer, ViewTracker $views): Response
    {
        $snapshot = $renderer->snapshot($token);

        if ($snapshot === null) {
            return response(self::NOT_FOUND_HTML, 404);
        }

        $data = $renderer->render($snapshot, withCss: true);
        $views->touch($snapshot->widgetId);

        return response()->view('render.show', [
            'data' => $data,
            'json' => json_encode($data->toArray(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR),
        ])->header('Cache-Control', 'no-store');
    }
}
