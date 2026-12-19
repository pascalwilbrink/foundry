<?php

declare(strict_types=1);

namespace Foundry\AuditTrail\Contracts;

use Foundry\AuditTrail\Models\AuditTrailEntry;
use Illuminate\Database\Eloquent\Model;

interface RecordsActivity
{
    /**
     * Record an activity, or return null when recording is disabled.
     *
     * @param  array<string, mixed>  $properties
     */
    public function record(
        string $event,
        ?Model $actor = null,
        ?Model $subject = null,
        array $properties = [],
    ): ?AuditTrailEntry;
}
