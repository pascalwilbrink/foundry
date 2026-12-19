<?php

declare(strict_types=1);

namespace Foundry\AuditTrail;

use Foundry\AuditTrail\Commands\PruneAuditTrailCommand;
use Foundry\AuditTrail\Contracts\RecordsActivity;
use Foundry\AuditTrail\Repositories\DatabaseRecordsActivity;
use Illuminate\Support\ServiceProvider;

class AuditTrailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/audit-trail.php', 'audit-trail');

        $this->app->bind(RecordsActivity::class, DatabaseRecordsActivity::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/audit-trail.php' => config_path('audit-trail.php'),
            ], 'audit-trail-config');

            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'audit-trail-migrations');

            $this->commands([PruneAuditTrailCommand::class]);
        }
    }
}
