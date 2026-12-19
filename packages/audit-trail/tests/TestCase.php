<?php

declare(strict_types=1);

namespace Foundry\AuditTrail\Tests;

use Foundry\AuditTrail\Providers\AuditTrailServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [AuditTrailServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $migration = require __DIR__.'/../database/migrations/2025_01_01_000000_create_audit_trail_entries_table.php';
        $migration->up();

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
        });
    }
}
