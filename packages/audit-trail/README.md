# Foundry Audit Trail

`foundry/audit-trail` records application activity in a database table. Entries have an event name, optional polymorphic actor and subject, JSON properties, and the time they occurred.

## Requirements

- PHP 8.2 or later
- Laravel 12 or 13

## Installation

```sh
composer require foundry/audit-trail
php artisan vendor:publish --tag=audit-trail-config
php artisan vendor:publish --tag=audit-trail-migrations
php artisan migrate
```

Laravel discovers and registers the service provider automatically. The migration creates `audit_trail_entries` by default.

## Configuration

Publish `config/audit-trail.php` to change settings:

```php
return [
    'enabled' => true,
    'table' => 'audit_trail_entries',
];
```

Set `enabled` to `false` to make recording calls return `null` without writing an entry. Change `table` to use another table name; set it before running the published migration so the migration creates the matching table.

## Recording activity

Resolve the `RecordsActivity` contract from the container. Actor and subject are any Eloquent models and may be omitted. Properties must be an array of JSON-serializable values.

```php
use App\Models\Order;
use App\Models\User;
use Foundry\AuditTrail\Contracts\RecordsActivity;

$entry = app(RecordsActivity::class)->record(
    event: 'order.refunded',
    actor: User::findOrFail(1),
    subject: Order::findOrFail(42),
    properties: ['amount' => 125.00, 'currency' => 'USD'],
);
```

When recording is disabled, `record()` returns `null`; otherwise, it returns the saved `AuditTrailEntry` model. Entries can be queried with Eloquent scopes:

```php
use Foundry\AuditTrail\Models\AuditTrailEntry;

$refunds = AuditTrailEntry::query()->forEvent('order.refunded')->latest('occurred_at')->get();
$userActivity = AuditTrailEntry::query()->byActor($user)->get();
$orderActivity = AuditTrailEntry::query()->forSubject($order)->get();
```

The model also provides `actor()` and `subject()` polymorphic relations.

## Pruning old entries

The `audit-trail:prune` command deletes entries older than the given number of days. The default is 30 days; provide a positive integer to override it:

```sh
php artisan audit-trail:prune
php artisan audit-trail:prune --days=90
```

## Development

```sh
composer install
composer test
composer format
```
