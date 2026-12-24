<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Boot the application and refuse to run against a non-testing database.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->guardTestingDatabase();
    }

    /**
     * Skip the test when the named Fortify feature is disabled.
     */
    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * Abort when the active connection is not the dedicated testing database.
     */
    private function guardTestingDatabase(): void
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if (
            $connection === 'pgsql'
            && ($database === 'molofy_testing' || str_starts_with($database, 'molofy_testing_test_'))
        ) {
            return;
        }

        throw new RuntimeException(
            "Tests must use the pgsql database molofy_testing; [{$connection}/{$database}] given.",
        );
    }
}
