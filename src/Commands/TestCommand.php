<?php

namespace SignalStack\Laravel\Commands;

use Illuminate\Console\Command;
use SignalStack\Laravel\SignalStackClient;

class TestCommand extends Command
{
    protected $signature = 'signalstack:test';

    protected $description = 'Send a test error to SignalStack';

    public function handle(SignalStackClient $client): int
    {
        $this->info('Sending test error to SignalStack...');

        $result = $client->sendError([
            'message' => 'Test Error: SignalStack SDK connectivity test',
            'level' => 'error',
            'environment' => config('signalstack.environment'),
            'source' => config('signalstack.source'),
            'context' => [
                'type' => 'sdk_test',
                'php_version' => PHP_VERSION,
            ],
            'occurred_at' => now()->toIso8601String(),
        ]);

        if ($result) {
            $this->info('Test error sent successfully!');

            return self::SUCCESS;
        }

        $this->error('Failed to send test error. Check your configuration.');

        return self::FAILURE;
    }
}
