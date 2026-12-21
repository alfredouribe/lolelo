<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Widget;
use App\Support\Widgets\PublicToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * widgets.token.regenerate (AC-005-10): a new public token; the old URL answers 404 at once
 * because saving the widget drops its render cache (Widget::booted). Id and config stay (BR-005-3).
 */
final class WidgetTokenController extends Controller
{
    public function __invoke(Widget $widget): RedirectResponse
    {
        Gate::authorize('manage', $widget);

        $widget->public_token = PublicToken::generate();
        $widget->save();

        return back()->with('success', __('widgets.flash.token_regenerated'));
    }
}
