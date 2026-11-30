<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Safety guard: tests may run migrate:fresh (RefreshDatabase), so refuse to start unless the
     * connection points at a database whose name ends in "_testing". This protects the development
     * database if config is cached or the DB settings are overridden.
     *
     * Implemented in setUpTraits() — which runs after the application boots and BEFORE any database
     * trait — because RefreshDatabase defines its own beforeRefreshingDatabase(), which would
     * silently override a hook defined here.
     */
    protected function setUpTraits()
    {
        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if (! str_ends_with($database, '_testing')) {
            throw new RuntimeException("Refusing to run tests against non-testing database [{$database}].");
        }

        return parent::setUpTraits();
    }
}
