<?php

declare(strict_types=1);

namespace Foundry\AuditTrail\Tests;

use Foundry\AuditTrail\Contracts\RecordsActivity;
use Foundry\AuditTrail\Models\AuditTrailEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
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

    $indexes = Schema::getIndexes('audit_trail_entries');

    expect(array_column($indexes, 'columns'))->toContain(
        ['event'],
        ['actor_type', 'actor_id'],
        ['subject_type', 'subject_id'],
    );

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

class TestUuidUser extends Model
{
    protected $table = 'uuid_users';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];
}

it('records and filters activities for UUID and numeric actors', function (): void {
    Schema::create('uuid_users', function (Blueprint $table): void {
        $table->string('id')->primary();
        $table->string('name');
    });

    $uuidActor = TestUuidUser::query()->create([
        'id' => '01J2Z8A1-4B23-7C11-9A55-123456789ABC',
        'name' => 'UUID actor',
    ]);
    $numericActor = TestUser::query()->create(['name' => 'Numeric actor']);

    $uuidEntry = app(RecordsActivity::class)->record('uuid.actor.event', $uuidActor);
    $numericEntry = app(RecordsActivity::class)->record('numeric.actor.event', $numericActor);

    expect($uuidEntry->actor_id)->toBe($uuidActor->getKey())
        ->and(AuditTrailEntry::byActor($uuidActor)->sole()->is($uuidEntry))->toBeTrue()
        ->and($numericEntry->refresh()->actor_id)->toBe((string) $numericActor->getKey())
        ->and(AuditTrailEntry::byActor($numericActor)->sole()->is($numericEntry))->toBeTrue();
});

it('publishes its config and migration and runs the published migration', function (): void {
    foreach (glob(database_path('migrations/*_create_audit_trail_entries_table.php')) ?: [] as $migration) {
        unlink($migration);
    }

    Artisan::call('vendor:publish', [
        '--tag' => 'audit-trail-config',
        '--force' => true,
    ]);
    Artisan::call('vendor:publish', [
        '--tag' => 'audit-trail-migrations',
        '--force' => true,
    ]);

    expect(file_exists(config_path('audit-trail.php')))->toBeTrue()
        ->and(require config_path('audit-trail.php'))->toMatchArray([
            'enabled' => true,
            'table' => 'audit_trail_entries',
        ]);

    $publishedMigrations = glob(database_path('migrations/*_create_audit_trail_entries_table.php'));

    expect($publishedMigrations)->not->toBeFalse()
        ->and($publishedMigrations)->toHaveCount(1);

    Schema::dropIfExists('audit_trail_entries');

    Artisan::call('migrate', [
        '--path' => $publishedMigrations[0],
        '--realpath' => true,
        '--force' => true,
    ]);

    expect(Schema::hasTable('audit_trail_entries'))->toBeTrue()
        ->and(Schema::hasColumns('audit_trail_entries', [
            'event', 'actor_type', 'actor_id', 'subject_type', 'subject_id', 'properties', 'occurred_at',
        ]))->toBeTrue();
});
