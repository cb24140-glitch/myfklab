<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\ConfigurationUrlParser;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * The only database tests may use. RefreshDatabase runs migrate:fresh, which drops every table,
     * so any other target would destroy real data.
     */
    private const TESTING_DATABASE = 'myfklab_testing';

    /** Local database servers only, so a misconfiguration can never reach a shared or remote server. */
    private const ALLOWED_HOSTS = ['127.0.0.1', 'localhost', '::1'];

    private const ALLOWED_PORTS = [3306];

    /**
     * Pages render the @vite directive; tests should not depend on a compiled frontend build.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Safety guard, run in setUpTraits() because that happens after the application boots and BEFORE
     * any database trait. (RefreshDatabase defines its own beforeRefreshingDatabase(), which would
     * silently override a hook defined here.) It checks the configuration the connection would
     * actually use, resolved the same way Laravel resolves it, without opening a connection, and
     * refuses to run on anything other than the local myfklab_testing database.
     */
    protected function setUpTraits()
    {
        $this->ensureTestingDatabase();

        return parent::setUpTraits();
    }

    private function ensureTestingDatabase(): void
    {
        if (! $this->app->environment('testing')) {
            $this->refuse('APP_ENV must be "testing".');
        }

        // A cached configuration ignores the values phpunit.xml forces.
        if ($this->app->configurationIsCached()) {
            $this->refuse('the configuration is cached. Run "php artisan config:clear" first.');
        }

        $name = config('database.default');
        $config = config("database.connections.{$name}");

        if ($name !== 'mysql' || ! is_array($config)) {
            $this->refuse('the default connection must be "mysql".');
        }

        // A database URL overrides the host and database when the connection opens; phpunit.xml forces DB_URL empty.
        if (filled($config['url'] ?? null)) {
            $this->refuse('a database URL (DB_URL) is set.');
        }

        $effective = (new ConfigurationUrlParser)->parseConfiguration($config);

        if (($effective['driver'] ?? null) !== 'mysql') {
            $this->refuse('the connection must use the MySQL driver.');
        }

        // Read/write splitting and Unix sockets choose a server other than the host checked below.
        if (isset($effective['read']) || isset($effective['write']) || filled($effective['unix_socket'] ?? null)) {
            $this->refuse('read/write hosts and Unix sockets are not supported for tests.');
        }

        if (($effective['database'] ?? null) !== self::TESTING_DATABASE) {
            $this->refuse('the database must be exactly "'.self::TESTING_DATABASE.'".');
        }

        if (! in_array($effective['host'] ?? null, self::ALLOWED_HOSTS, true)) {
            $this->refuse('the database host must be local ('.implode(', ', self::ALLOWED_HOSTS).').');
        }

        $port = $effective['port'] ?? null;

        if (! is_numeric($port) || ! in_array((int) $port, self::ALLOWED_PORTS, true)) {
            $this->refuse('the database port must be '.implode(' or ', self::ALLOWED_PORTS).'.');
        }
    }

    private function refuse(string $reason): never
    {
        throw new RuntimeException('Refusing to run tests against this database: '.$reason);
    }
}
