# SignalStack Laravel SDK

Laravel SDK for sending error logs to a SignalStack server.

## Requirements

- PHP 8.1+
- Laravel 10, 11, or 12

## Installation

```bash
composer require signalstack/laravel
```

Publish the config file:

```bash
php artisan vendor:publish --tag=signalstack-config
```

## Configuration

Add these variables to your `.env`:

```env
SIGNALSTACK_URL=https://your-signalstack-server.com
SIGNALSTACK_API_KEY=your-project-api-key
SIGNALSTACK_ENVIRONMENT=production
SIGNALSTACK_SOURCE=my-app
SIGNALSTACK_LEVEL=error
```

| Variable | Default | Description |
|---|---|---|
| `SIGNALSTACK_URL` | `http://localhost:8000` | Your SignalStack server URL |
| `SIGNALSTACK_API_KEY` | — | Project API key (from the SignalStack dashboard) |
| `SIGNALSTACK_ENVIRONMENT` | `APP_ENV` value | Environment name sent with each error |
| `SIGNALSTACK_SOURCE` | `APP_NAME` value | Source identifier sent with each error |
| `SIGNALSTACK_LEVEL` | `error` | Minimum log level to capture |
| `SIGNALSTACK_TIMEOUT` | `5` | HTTP request timeout in seconds |
| `SIGNALSTACK_EXCEPTION_HANDLER` | `true` | Auto-capture unhandled exceptions |

## Usage

### Facade

```php
use SignalStack\Laravel\Facades\SignalStack;

SignalStack::error('Something went wrong');
SignalStack::warning('Disk space low', ['free_mb' => 512]);
SignalStack::critical('Database connection failed');
```

### Capturing exceptions

```php
use SignalStack\Laravel\Facades\SignalStack;

try {
    // ...
} catch (\Throwable $e) {
    SignalStack::captureException($e);
}
```

Unhandled exceptions are also captured automatically when `SIGNALSTACK_EXCEPTION_HANDLER=true` (the default).

### As a Laravel log channel

Add the channel to `config/logging.php`:

```php
'channels' => [
    // ...
    'signalstack' => [
        'driver' => 'custom',
        'via' => \SignalStack\Laravel\Logging\SignalStackLogChannel::class,
    ],
],
```

Include it in your log stack so `Log::error(...)` forwards to SignalStack automatically:

```php
'stack' => [
    'driver' => 'stack',
    'channels' => ['daily', 'signalstack'],
],
```

### Artisan commands

```bash
# Send a test error to verify connectivity
php artisan signalstack:test

# Check the health of your SignalStack server
php artisan signalstack:health
```

## Advanced

### Batch mode

Accumulate errors and send them in a single request instead of one-by-one:

```env
SIGNALSTACK_BATCH_ENABLED=true
SIGNALSTACK_BATCH_SIZE=10
```

The batch is flushed automatically when it reaches the configured size, or when the application terminates.

### Queue mode

Send errors asynchronously via a queue worker:

```env
SIGNALSTACK_QUEUE_ENABLED=true
SIGNALSTACK_QUEUE_CONNECTION=redis
SIGNALSTACK_QUEUE_NAME=signalstack
```

### Minimum log level

Only capture errors at or above a given severity:

```env
# Accepted values: debug, info, notice, warning, error, critical, alert, emergency
SIGNALSTACK_LEVEL=warning
```

### Context collection

Context fields collected automatically with each error (all enabled by default):

```php
// config/signalstack.php
'context' => [
    'request_url'    => true,
    'user_id'        => true,
    'ip'             => true,
    'php_version'    => true,
    'laravel_version'=> true,
    'hostname'       => true,
],
```
