<?php

declare(strict_types=1);

namespace Foundry\AuditTrail\Providers;

use Foundry\AuditTrail\Commands\PruneAuditTrailCommand;
use Foundry\AuditTrail\Contracts\RecordsActivity;
use Foundry\AuditTrail\Repositories\DatabaseRecordsActivity;
use Illuminate\Support\ServiceProvider;

class AuditTrailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/audit-trail.php', 'audit-trail');

        $this->app->bind(RecordsActivity::class, DatabaseRecordsActivity::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../../config/audit-trail.php' => config_path('audit-trail.php'),
        ], 'audit-trail-config');

        $this->publishes([
            __DIR__.'/../../database/migrations/2025_01_01_000000_create_audit_trail_entries_table.php' => database_path('migrations/2025_01_01_000000_create_audit_trail_entries_table.php'),
        ], 'audit-trail-migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([PruneAuditTrailCommand::class]);
        }
    }
}
