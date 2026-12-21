<?php

declare(strict_types=1);

use App\Http\Controllers\Render\ShowWidgetController;
use App\Http\Controllers\Render\WidgetDataController;
use Illuminate\Support\Facades\Route;

/*
| Render domain (config app.render_domain), `render` middleware group: no session, no CSRF,
| no Inertia (BR-005-1). Registered in bootstrap/app.php.
*/

Route::get('/w/{token}', ShowWidgetController::class)->name('render.show');
Route::get('/w/{token}/data', WidgetDataController::class)->name('render.data');
