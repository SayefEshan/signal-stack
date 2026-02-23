<?php

namespace SignalStack\Laravel\Logging;

use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;
use SignalStack\Laravel\Enums\LogLevel;
use SignalStack\Laravel\SignalStackManager;
use Throwable;

class SignalStackLogHandler extends AbstractProcessingHandler
{
    private SignalStackManager $manager;

    public function __construct(SignalStackManager $manager, int|string|Level $level = Level::Debug, bool $bubble = true)
    {
        parent::__construct($level, $bubble);
        $this->manager = $manager;
    }

    protected function write(LogRecord $record): void
    {
        $logLevel = $this->mapMonologLevel($record->level);

        if ($logLevel === null) {
            return;
        }

        $context = $record->context;
        $file = null;
        $line = null;
        $stackTrace = null;

        if (isset($context['exception']) && $context['exception'] instanceof Throwable) {
            $exception = $context['exception'];
            $file = $exception->getFile();
            $line = $exception->getLine();
            $stackTrace = $exception->getTraceAsString();
            $context['exception_class'] = get_class($exception);
            $context['code'] = $exception->getCode();
            unset($context['exception']);
        }

        $this->manager->log($logLevel, $record->message, $context ?: null, $file, $line, $stackTrace);
    }

    public static function mapMonologLevel(Level $level): ?LogLevel
    {
        return match ($level) {
            Level::Debug => LogLevel::Debug,
            Level::Info => LogLevel::Info,
            Level::Notice => LogLevel::Notice,
            Level::Warning => LogLevel::Warning,
            Level::Error => LogLevel::Error,
            Level::Critical => LogLevel::Critical,
            Level::Alert => LogLevel::Alert,
            Level::Emergency => LogLevel::Emergency,
        };
    }
}
