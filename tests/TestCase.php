<?php

declare(strict_types=1);

namespace Tests;

use App\Riot\Contracts\RiotClient;
use App\Riot\FakeRiotClient;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests never depend on compiled assets (public/build, public/build-render).
        $this->withoutVite();

        // BR-003-4: CI never calls the Riot API (nor any other real HTTP endpoint).
        $this->app->instance(RiotClient::class, new FakeRiotClient);
        Http::preventStrayRequests();
    }
}
