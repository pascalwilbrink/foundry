<?php

declare(strict_types=1);

namespace Foundry\AuditTrail\Tests;

use Foundry\AuditTrail\Contracts\RecordsActivity;
use Foundry\AuditTrail\Models\AuditTrailEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

class TestUser extends Model
{
    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];
}

it('binds the recording contract and records entries with defaults', function (): void {
    expect(app(RecordsActivity::class))->toBeInstanceOf(RecordsActivity::class);

    $entry = app(RecordsActivity::class)->record('user.created');

    expect($entry)->toBeInstanceOf(AuditTrailEntry::class)
        ->and($entry->event)->toBe('user.created')
        ->and($entry->actor_id)->toBeNull()
        ->and($entry->subject_id)->toBeNull()
        ->and($entry->properties)->toBe([])
        ->and($entry->occurred_at)->not->toBeNull()
        ->and(AuditTrailEntry::count())->toBe(1);
});

it('records actor, subject and properties and supports filters', function (): void {
    $actor = TestUser::query()->create(['name' => 'Ada']);
    $subject = TestUser::query()->create(['name' => 'Report']);

    $entry = app(RecordsActivity::class)->record(
        'report.updated',
        $actor,
        $subject,
        ['status' => 'published'],
    );
    app(RecordsActivity::class)->record('report.deleted');

    expect($entry->actor_id)->toBe($actor->getKey())
        ->and($entry->subject_id)->toBe($subject->getKey())
        ->and($entry->properties)->toBe(['status' => 'published'])
        ->and($entry->actor->is($actor))->toBeTrue()
        ->and($entry->subject->is($subject))->toBeTrue()
        ->and(AuditTrailEntry::forEvent('report.updated')->count())->toBe(1)
        ->and(AuditTrailEntry::byActor($actor)->count())->toBe(1)
        ->and(AuditTrailEntry::forSubject($subject)->count())->toBe(1);
});

it('does not record when disabled by configuration', function (): void {
    config()->set('audit-trail.enabled', false);

    expect(app(RecordsActivity::class)->record('user.created'))->toBeNull()
        ->and(AuditTrailEntry::count())->toBe(0);
});

it('uses the configured table name and migrates the expected columns', function (): void {
    expect(config('audit-trail.enabled'))->toBeTrue()
        ->and(config('audit-trail.table'))->toBe('audit_trail_entries')
        ->and(Schema::hasTable('audit_trail_entries'))->toBeTrue()
        ->and(Schema::hasColumns('audit_trail_entries', [
            'event', 'actor_type', 'actor_id', 'subject_type', 'subject_id', 'properties', 'occurred_at',
        ]))->toBeTrue();

    config()->set('audit-trail.table', 'custom_activity_log');
    $migration = require __DIR__.'/../database/migrations/2025_01_01_000000_create_audit_trail_entries_table.php';
    $migration->up();

    expect(Schema::hasTable('custom_activity_log'))->toBeTrue();
    expect(app(RecordsActivity::class)->record('custom.table'))->toBeInstanceOf(AuditTrailEntry::class);
});

it('prunes only entries older than the requested number of days', function (): void {
    AuditTrailEntry::query()->create([
        'event' => 'old.event',
        'properties' => [],
        'occurred_at' => now()->subDays(31),
    ]);
    AuditTrailEntry::query()->create([
        'event' => 'recent.event',
        'properties' => [],
        'occurred_at' => now()->subDays(2),
    ]);

    Artisan::call('audit-trail:prune', ['--days' => 30]);

    expect(AuditTrailEntry::count())->toBe(1)
        ->and(AuditTrailEntry::first()->event)->toBe('recent.event');
});

it('rejects invalid prune day counts', function (): void {
    expect(Artisan::call('audit-trail:prune', ['--days' => 'zero']))->toBe(1)
        ->and(AuditTrailEntry::count())->toBe(0);
});
