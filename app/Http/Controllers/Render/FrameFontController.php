<?php

declare(strict_types=1);

namespace App\Http\Controllers\Render;

use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * GET /frame-fonts/{file} (frame.fonts, AC-009-14): the widget fonts for the sandboxed iframe of
 * custom code. That iframe has an opaque origin ("null"), so fonts are cross-origin and need CORS;
 * public/fonts is served by the web server without it. Only the files of public/fonts.
 */
final class FrameFontController extends Controller
{
    public function __invoke(string $file): BinaryFileResponse
    {
        $path = public_path("fonts/{$file}");
        abort_unless(preg_match('/^[a-z0-9-]+\.woff2$/', $file) === 1 && is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'font/woff2',
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
