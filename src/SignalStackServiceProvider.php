<?php

namespace SignalStack\Laravel;

use Illuminate\Support\ServiceProvider;
use SignalStack\Laravel\Commands\HealthCommand;
use SignalStack\Laravel\Commands\TestCommand;

class SignalStackServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/signalstack.php', 'signalstack');

        $this->app->singleton(SignalStackClient::class, function ($app) {
            return new SignalStackClient(
                baseUrl: config('signalstack.url'),
                apiKey: config('signalstack.api_key'),
                timeout: (int) config('signalstack.timeout', 5),
            );
        });

        $this->app->singleton(SignalStackManager::class, function ($app) {
            return new SignalStackManager(
                client: $app->make(SignalStackClient::class),
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/signalstack.php' => config_path('signalstack.php'),
        ], 'signalstack-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                TestCommand::class,
                HealthCommand::class,
            ]);
        }

        $this->registerExceptionHandler();
    }

    private function registerExceptionHandler(): void
    {
        if (! config('signalstack.exception_handler', true)) {
            return;
        }

        if (! config('signalstack.api_key')) {
            return;
        }

        try {
            $handler = $this->app->make(\Illuminate\Contracts\Debug\ExceptionHandler::class);

            if (method_exists($handler, 'reportable')) {
                $handler->reportable(function (\Throwable $e) {
                    $this->app->make(SignalStackManager::class)->captureException($e);
                })->stop(false);
            }
        } catch (\Throwable) {
            // silently skip if exception handler not available
        }
    }
}
