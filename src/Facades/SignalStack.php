<?php

namespace SignalStack\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use SignalStack\Laravel\SignalStackManager;

/**
 * @method static void log(\SignalStack\Laravel\Enums\LogLevel $level, string $message, ?array $context = null, ?string $file = null, ?int $line = null, ?string $stackTrace = null)
 * @method static void error(string $message, ?array $context = null)
 * @method static void warning(string $message, ?array $context = null)
 * @method static void critical(string $message, ?array $context = null)
 * @method static void captureException(\Throwable $e)
 * @method static void flush()
 *
 * @see \SignalStack\Laravel\SignalStackManager
 */
class SignalStack extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SignalStackManager::class;
    }
}
