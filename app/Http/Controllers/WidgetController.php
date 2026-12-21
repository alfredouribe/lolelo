<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Widgets\SaveWidget;
use App\Data\Widgets\WidgetUpsertData;
use App\Http\Presenters\WidgetPresenter;
use App\Models\User;
use App\Models\Widget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Widget editor CRUD (004). Other users' widgets → 404 (AC-004-16). */
final class WidgetController extends Controller
{
    public function __construct(private readonly WidgetPresenter $presenter) {}

    public function create(Request $request): Response
    {
        return Inertia::render('Widgets/Create', $this->presenter->formPage($this->user($request), null)->toArray());
    }

    public function store(Request $request, SaveWidget $save): RedirectResponse
    {
        $widget = $save->create($this->user($request), WidgetUpsertData::validateAndCreate($request->all()));

        return redirect()->route('widgets.edit', $widget)->with('success', self::flash('created', $save));
    }

    public function edit(Request $request, Widget $widget): Response
    {
        Gate::authorize('manage', $widget);

        $widget->load(['player', 'template']);

        return Inertia::render('Widgets/Edit', $this->presenter->formPage($this->user($request), $widget)->toArray());
    }

    public function update(Request $request, Widget $widget, SaveWidget $save): RedirectResponse
    {
        Gate::authorize('manage', $widget);

        $save->update($widget, WidgetUpsertData::validateAndCreate($request->all()));

        return back()->with('success', self::flash('saved', $save));
    }

    public function destroy(Widget $widget): RedirectResponse
    {
        Gate::authorize('manage', $widget);

        $widget->delete();

        return redirect()->route('dashboard')->with('success', __('widgets.flash.deleted'));
    }

    /** AC-007-10: a save with sanitizer warnings says how many. */
    private static function flash(string $key, SaveWidget $save): string
    {
        return $save->warnings() > 0
            ? trans_choice('widgets.flash.saved_with_warnings', $save->warnings(), ['count' => $save->warnings()])
            : __('widgets.flash.'.$key);
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
