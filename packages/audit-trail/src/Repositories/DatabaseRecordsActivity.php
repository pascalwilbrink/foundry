<?php

declare(strict_types=1);

namespace Foundry\AuditTrail\Repositories;

use Foundry\AuditTrail\Contracts\RecordsActivity;
use Foundry\AuditTrail\Models\AuditTrailEntry;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Database\Eloquent\Model;

class DatabaseRecordsActivity implements RecordsActivity
{
    public function __construct(private readonly ConfigRepository $config) {}

    /** @param array<string, mixed> $properties */
    public function record(
        string $event,
        ?Model $actor = null,
        ?Model $subject = null,
        array $properties = [],
    ): ?AuditTrailEntry {
        if (! $this->config->get('audit-trail.enabled', true)) {
            return null;
        }

        $entry = new AuditTrailEntry([
            'event' => $event,
            'properties' => $properties,
            'occurred_at' => now(),
        ]);

        if ($actor !== null) {
            $entry->actor()->associate($actor);
        }

        if ($subject !== null) {
            $entry->subject()->associate($subject);
        }

        $entry->save();

        return $entry;
    }
}
