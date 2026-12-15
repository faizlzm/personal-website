<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        if (!app()->environment('testing') || config('database.default')!=='sqlite' || config('database.connections.sqlite.database')!==':memory:' || filled(config('database.connections.sqlite.url'))) throw new \RuntimeException('Safety stop: SQLite :memory: required.');
        if (DB::connection()->getDriverName()!=='sqlite' || DB::connection()->getDatabaseName()!==':memory:') throw new \RuntimeException('Safety stop: wrong effective database.');
        $this->artisan('migrate')->assertExitCode(0);
        $this->withoutVite();
        $this->get('/')->assertStatus(200);
    }
}
