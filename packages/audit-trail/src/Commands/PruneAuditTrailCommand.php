<?php

declare(strict_types=1);

namespace Foundry\AuditTrail\Commands;

use Foundry\AuditTrail\Models\AuditTrailEntry;
use Illuminate\Console\Command;

class PruneAuditTrailCommand extends Command
{
    protected $signature = 'audit-trail:prune {--days=30 : Delete entries older than this many days}';

    protected $description = 'Delete old audit trail entries';

    public function handle(): int
    {
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT);

        if ($days === false || $days < 1) {
            $this->error('The --days option must be a positive integer.');

            return self::FAILURE;
        }

        $deleted = AuditTrailEntry::query()
            ->where('occurred_at', '<', now()->subDays($days))
            ->delete();

        $this->info("Deleted {$deleted} audit trail entries.");

        return self::SUCCESS;
    }
}
