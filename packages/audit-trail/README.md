# Foundry Audit Trail

`foundry/audit-trail` records application activity in a database table. Entries have an event name, optional polymorphic actor and subject, JSON properties, and the time they occurred. It provides storage and Eloquent queries; it does not add routes, user interfaces, or automatic model-event recording.

## Requirements

- PHP 8.2 or later
- Laravel 12 or 13

Laravel's package discovery registers the service provider automatically. The package's `RecordsActivity` contract is bound to its database implementation and can be replaced by an application binding when custom storage is needed.

## Installation

```sh
composer require foundry/audit-trail
php artisan vendor:publish --tag=audit-trail-migrations
php artisan migrate
```

Laravel discovers and registers the service provider automatically. Publishing the configuration is optional; package defaults work without publishing it. To create an application-owned config file, run:

```sh
php artisan vendor:publish --tag=audit-trail-config
```

Migrations are published with a timestamped filename and are run only when the application runs `php artisan migrate`.

## Configuration

The package defaults are:

```php
return [
    'enabled' => true,
    'table' => 'audit_trail_entries',
];
```

- `enabled` (`true`): set to `false` to make recording calls return `null` without writing an entry.
- `table` (`audit_trail_entries`): table used by the model and migration. Set this before publishing/running the migration if you use a custom table name.

## Recording activity

Resolve the `RecordsActivity` contract from the container. Actor and subject are any Eloquent models (including models with numeric, UUID, or ULID keys) and may be omitted. Properties must be an array of JSON-serializable values.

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

The `audit-trail:prune` command deletes entries older than the given number of days. The default is 30 days; pass a positive integer to override it:

```sh
php artisan audit-trail:prune
php artisan audit-trail:prune --days=90
```

## Development

Run the package test suite and formatter from this directory:

```sh
composer install
composer test
composer format
```

See [CHANGELOG.md](CHANGELOG.md) for changes. Contributions and support requests belong in the Foundry repository. Licensed under the [MIT License](LICENSE).
