<?php

namespace SignalStack\Laravel\Logging;

use Monolog\Logger;

class SignalStackLogChannel
{
    public function __invoke(array $config): Logger
    {
        return new Logger('signalstack', [
            app(SignalStackLogHandler::class),
        ]);
    }
}
