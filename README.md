# Mutable Observer Package for Laravel

[![Latest Version on Packagist](https://img.shields.io/packagist/v/akaunting/laravel-mutable-observer.svg?style=flat-square)](https://packagist.org/packages/akaunting/laravel-mutable-observer)
[![Total Downloads](https://img.shields.io/packagist/dt/akaunting/laravel-mutable-observer.svg?style=flat-square)](https://packagist.org/packages/akaunting/laravel-mutable-observer)
[![Tests](https://img.shields.io/github/actions/workflow/status/akaunting/laravel-mutable-observer/tests.yml?branch=master&label=tests&style=flat-square)](https://github.com/akaunting/laravel-mutable-observer/actions/workflows/tests.yml)
[![Code Quality](https://img.shields.io/github/actions/workflow/status/akaunting/laravel-mutable-observer/tests.yml?branch=master&label=code%20quality&style=flat-square)](https://github.com/akaunting/laravel-mutable-observer/actions/workflows/tests.yml)
[![codecov](https://img.shields.io/codecov/c/github/akaunting/laravel-mutable-observer?style=flat-square)](https://codecov.io/gh/akaunting/laravel-mutable-observer)
[![StyleCI](https://github.styleci.io/repos/462492001/shield?style=flat-square)](https://styleci.io/repos/462492001)
[![PHPStan Level](https://img.shields.io/badge/PHPStan-level%20max-brightgreen.svg?style=flat-square)](phpstan.neon)
[![Psalm Type Coverage](https://img.shields.io/badge/Psalm-level%201-brightgreen.svg?style=flat-square)](psalm.xml)
[![License](https://img.shields.io/github/license/akaunting/laravel-mutable-observer?style=flat-square)](LICENSE.md)

This package allows you to `mute` and `unmute` specific observer events at will. It ships with a trait that adds mutable methods to your observer classes, making it perfect for testing scenarios and preventing unwanted side effects.

## Features

- ✅ **Mute specific events** - Target individual observer methods
- ✅ **Mute all events** - Silence entire observers with a single call
- ✅ **Framework integration** - Seamlessly works with Laravel's observer system
- ✅ **Dependency injection friendly** - Observers with constructor dependencies can be muted
- ✅ **Respects after-commit observers** - Unmuted events still wait for the transaction to commit
- ✅ **Laravel 10.30+, 11, 12 and 13 support**
- ✅ **PHP 8.2+ support**
- ✅ **Type-safe** - Full type declarations for better IDE support
- ✅ **Zero dependencies** - Only requires Laravel framework
- ✅ **Well tested** - Comprehensive test coverage

## Installation

Run the following command:

```bash
composer require akaunting/laravel-mutable-observer
```

## Usage

### Basic Setup

Add the `Mutable` trait to your observer class:

```php
namespace App\Observers;

use Akaunting\MutableObserver\Traits\Mutable;

class UserObserver
{
    use Mutable;

    public function creating($user)
    {
        // Send welcome email
        Mail::to($user->email)->send(new WelcomeEmail($user));
    }

    public function created($user)
    {
        // Log user creation
        Log::info("User created: {$user->email}");
    }

    public function updating($user)
    {
        // Validate changes
        // ...
    }
}
```

### Muting All Events

Perfect for testing scenarios where you want to disable all observer actions:

```php
UserObserver::mute();

// Create users without triggering any observer events
$user = User::create([
    'name' => 'John Doe',
    'email' => 'john@example.com',
]);
// No emails sent, no logs created

UserObserver::unmute();
```

### Muting Specific Events

Target individual observer methods while keeping others active:

```php
// Mute only the creating event (no welcome emails)
UserObserver::mute('creating');

$user = User::create(['name' => 'Jane Doe']);
// Creating event is muted, but created event still fires
```

### Muting Multiple Events

```php
// Mute multiple specific events
UserObserver::mute(['creating', 'updating']);

$user = User::create(['name' => 'Test User']);
$user->update(['name' => 'Updated Name']);
// Both creating and updating events are muted

UserObserver::unmute();
```

### Real-World Examples

#### Testing Scenario

```php
use Tests\TestCase;

class UserTest extends TestCase
{
    public function test_user_can_be_created_without_side_effects()
    {
        // Prevent emails and logs during testing
        UserObserver::mute();

        $user = User::factory()->create();

        $this->assertDatabaseHas('users', [
            'email' => $user->email,
        ]);

        UserObserver::unmute();
    }

    public function test_only_email_is_muted()
    {
        // Mute only email sending, keep logging
        UserObserver::mute('creating');

        Log::shouldReceive('info')->once();

        $user = User::factory()->create();
        // Email not sent, but log was created

        UserObserver::unmute();
    }
}
```

#### Bulk Operations

```php
// Disable the observer while importing many records
UserObserver::mute();

foreach ($rows as $row) {
    User::create($row);
}
// No observer methods called

UserObserver::unmute();
```

> Query builder methods such as `User::insert()` never fire model events, so they need no muting.

#### Conditional Muting

```php
use Illuminate\Support\Facades\App;

// Mute observers in specific environments
if (App::environment('testing')) {
    UserObserver::mute();
}

// Or use it for specific operations
$shouldNotify = false;

if (!$shouldNotify) {
    UserObserver::mute('creating');
}

$user = User::create($data);

if (!$shouldNotify) {
    UserObserver::unmute();
}
```

#### Using Constants

```php
use Akaunting\MutableObserver\Traits\Mutable;

// Use the built-in wildcard constant
UserObserver::mute(Mutable::WILDCARD_EVENT); // Same as mute()
```

## API Reference

### `Mutable::mute($events = null)`

Mutes the specified observer events. Each call replaces the events muted by the previous call: `mute('created')` followed by `mute('updated')` leaves only `updated` muted.

**Parameters:**
- `$events` (string|array|null) - The events to mute. Pass `null` or no arguments to mute all events.

**Returns:** void

**Examples:**
```php
UserObserver::mute();                    // Mute all events
UserObserver::mute('created');           // Mute single event
UserObserver::mute(['created', 'updated']); // Mute multiple events
```

### `Mutable::unmute()`

Unmutes all previously muted observer events and restores whatever the container held for the observer before it was muted (a singleton keeps its instance, a custom binding keeps working). Calling it on an observer that is not muted does nothing.

**Returns:** void

**Example:**
```php
UserObserver::unmute(); // Restore all observer functionality
```

### `Mutable::WILDCARD_EVENT`

A constant representing the wildcard event that mutes all observer methods.

**Value:** `'*'`

## Requirements

- PHP 8.2 or higher (8.3 or higher for Laravel 13)
- Laravel 10.30 or higher, 11, 12 or 13

## Upgrading from 3.x

- PHP 8.2 and Laravel 10.30 are now the minimum versions. Stay on 3.x (or 2.x) for older versions.
- `ProxyManager::register(object $target, array $events)` and `ProxyManager::unregister(object $target)` were replaced by `ProxyManager::mute(string $class, array $events)` and `ProxyManager::unmute(string $class)`. Code that only uses `Observer::mute()` and `Observer::unmute()` needs no change.
- `Proxy` is no longer bound in the container; the manager creates proxies itself.
- `unmute()` no longer leaves a shared instance of the observer behind in the container.

## Code Quality

This package maintains the highest code quality standards:

- ✅ **PHPStan Level Max** - Maximum static analysis level
- ✅ **Psalm Level 1** - Strictest type checking
- ✅ **PHP CS Fixer** - PSR-12 compliant code style
- ✅ **100% Test Coverage** - Unit tests plus end-to-end tests against real Eloquent models
- ✅ **Strict Types** - All files use `declare(strict_types=1)`

### Running Quality Checks

```bash
# Run all quality checks
composer quality

# Individual checks
composer test              # Run tests
composer test:coverage     # Run tests with coverage report
composer analyse           # Run PHPStan + Psalm
composer phpstan           # Run PHPStan only
composer psalm             # Run Psalm only
composer format            # Fix code style issues
composer format:check      # Check code style without fixing

# Using Makefile (Unix/Mac/WSL)
make quality              # Run all quality checks
make test                 # Run tests
make analyse              # Run static analysis
make format               # Fix code style
make help                 # Show all available commands
```

## How It Works

Laravel resolves an observer from the service container every time one of its events fires. When you call `mute()`, the package resolves your observer (with its dependencies) and binds a proxy under the observer's class name. The proxy swallows the muted events and forwards everything else, including properties such as `$afterCommit`, to the real observer. When you call `unmute()`, the container is put back exactly as it was.

### Limitations

- While an observer is muted, resolving it from the container (`app(UserObserver::class)`) returns the proxy, not a `UserObserver` instance. Code that type-hints the observer class itself will receive the proxy during that time.
- Queued observers (`ShouldQueue`) run in a queue worker, a separate process that does not see the mute.
- The mute lives in the container. In long-running processes such as Octane or queue workers, always unmute (see Best Practices below).

## Best Practices

1. **Always unmute after muting** - Especially in tests, use try-finally blocks:
   ```php
   try {
       UserObserver::mute();
       // Your code here
   } finally {
       UserObserver::unmute();
   }
   ```

2. **Use setUp and tearDown in tests**:
   ```php
   protected function setUp(): void
   {
       parent::setUp();
       UserObserver::mute();
   }

   protected function tearDown(): void
   {
       UserObserver::unmute();
       parent::tearDown();
   }
   ```

3. **Be specific when possible** - Mute only the events you need to disable:
   ```php
   UserObserver::mute('creating'); // Better than mute()
   ```

4. **Document muted events** - Add comments explaining why observers are muted:
   ```php
   // Mute email notifications during bulk import
   UserObserver::mute('created');
   ```

## Troubleshooting

**Q: Observer still firing after muting?**  
A: Make sure the observer is registered through Laravel's observer system and the trait is properly imported.

**Q: Can I mute observers globally?**  
A: Yes, mute them in a service provider's `boot()` method or middleware.

**Q: Does this work with model events?**  
A: Yes, it works with any observer registered via `Model::observe()`.

## Changelog

Please see [Releases](../../releases) for more information what has changed recently.

## Contributing

Pull requests are more than welcome. You must follow the PSR coding standards.

## Security

Please review [our security policy](https://github.com/akaunting/laravel-mutable-observer/security/policy) on how to report security vulnerabilities.

## Credits

- [Cüneyt Şentürk](https://github.com/cuneytsenturk)
- [Denis Duliçi](https://github.com/denisdulici)
- [Stephen Lewis](https://github.com/monooso)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [LICENSE](LICENSE.md) for more information.
