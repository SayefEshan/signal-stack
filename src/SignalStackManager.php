<?php

namespace SignalStack\Laravel;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Request;
use SignalStack\Laravel\Enums\LogLevel;
use SignalStack\Laravel\Jobs\SendBatchJob;
use SignalStack\Laravel\Jobs\SendErrorJob;
use Throwable;

class SignalStackManager
{
    private array $batch = [];

    private bool $terminatingRegistered = false;

    public function __construct(
        private readonly SignalStackClient $client,
    ) {}

    public function log(
        LogLevel $level,
        string $message,
        ?array $context = null,
        ?string $file = null,
        ?int $line = null,
        ?string $stackTrace = null,
    ): void {
        $minLevel = LogLevel::tryFrom(config('signalstack.level', 'error'));

        if ($minLevel && ! $level->meetsMinimum($minLevel)) {
            return;
        }

        $payload = $this->buildPayload($level, $message, $context, $file, $line, $stackTrace);

        if (config('signalstack.batch.enabled')) {
            $this->addToBatch($payload);

            return;
        }

        $this->send($payload);
    }

    public function error(string $message, ?array $context = null): void
    {
        $this->log(LogLevel::Error, $message, $context);
    }

    public function warning(string $message, ?array $context = null): void
    {
        $this->log(LogLevel::Warning, $message, $context);
    }

    public function critical(string $message, ?array $context = null): void
    {
        $this->log(LogLevel::Critical, $message, $context);
    }

    public function captureException(Throwable $e): void
    {
        $this->log(
            LogLevel::Error,
            $e->getMessage(),
            ['exception_class' => get_class($e), 'code' => $e->getCode()],
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString(),
        );
    }

    public function flush(): void
    {
        if (empty($this->batch)) {
            return;
        }

        $errors = $this->batch;
        $this->batch = [];

        if (config('signalstack.queue.enabled')) {
            SendBatchJob::dispatch($errors)
                ->onConnection(config('signalstack.queue.connection'))
                ->onQueue(config('signalstack.queue.name'));

            return;
        }

        $this->client->sendBatch($errors);
    }

    public function getBatchCount(): int
    {
        return count($this->batch);
    }

    private function buildPayload(
        LogLevel $level,
        string $message,
        ?array $context,
        ?string $file,
        ?int $line,
        ?string $stackTrace,
    ): array {
        $payload = [
            'level' => $level->value,
            'message' => $message,
            'environment' => config('signalstack.environment'),
            'source' => config('signalstack.source'),
            'occurred_at' => now()->toIso8601String(),
        ];

        if ($file !== null) {
            $payload['file'] = $file;
        }
        if ($line !== null) {
            $payload['line'] = $line;
        }
        if ($stackTrace !== null) {
            $payload['stack_trace'] = $stackTrace;
        }

        $enriched = $this->enrichContext($context ?? []);

        if (! empty($enriched)) {
            $payload['context'] = $enriched;
        }

        return $payload;
    }

    private function enrichContext(array $context): array
    {
        $toggles = config('signalstack.context', []);

        if (! empty($toggles['request_url']) && App::runningInConsole() === false) {
            $context['request_url'] = $context['request_url'] ?? Request::fullUrl();
        }

        if (! empty($toggles['user_id']) && App::runningInConsole() === false) {
            try {
                $user = Request::user();
                if ($user) {
                    $context['user_id'] = $context['user_id'] ?? $user->getKey();
                }
            } catch (Throwable) {
                // ignore
            }
        }

        if (! empty($toggles['ip']) && App::runningInConsole() === false) {
            $context['ip'] = $context['ip'] ?? Request::ip();
        }

        if (! empty($toggles['php_version'])) {
            $context['php_version'] = PHP_VERSION;
        }

        if (! empty($toggles['laravel_version'])) {
            $context['laravel_version'] = App::version();
        }

        if (! empty($toggles['hostname'])) {
            $context['hostname'] = gethostname();
        }

        return $context;
    }

    private function addToBatch(array $payload): void
    {
        $this->batch[] = $payload;

        if (! $this->terminatingRegistered) {
            App::terminating(fn () => $this->flush());
            $this->terminatingRegistered = true;
        }

        $batchSize = (int) config('signalstack.batch.size', 10);

        if (count($this->batch) >= $batchSize) {
            $this->flush();
        }
    }

    private function send(array $payload): void
    {
        if (config('signalstack.queue.enabled')) {
            SendErrorJob::dispatch($payload)
                ->onConnection(config('signalstack.queue.connection'))
                ->onQueue(config('signalstack.queue.name'));

            return;
        }

        $this->client->sendError($payload);
    }
}
