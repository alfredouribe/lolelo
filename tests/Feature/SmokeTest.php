<?php

declare(strict_types=1);

use App\Support\Stubs;

it('is healthy', function (): void {
    $this->get('/up')->assertOk();
});

it('never enables stubs in production', function (): void {
    config(['app.stubs' => true]);
    app()->detectEnvironment(fn () => 'production');

    expect(Stubs::enabled())->toBeFalse();
});
