<?php

namespace SignalStack\Laravel\Commands;

use Illuminate\Console\Command;
use SignalStack\Laravel\SignalStackClient;

class HealthCommand extends Command
{
    protected $signature = 'signalstack:health';

    protected $description = 'Check SignalStack health status';

    public function handle(SignalStackClient $client): int
    {
        $this->info('Checking SignalStack health...');

        $result = $client->health();

        if ($result === null) {
            $this->error('Could not reach SignalStack. Check your URL and network.');

            return self::FAILURE;
        }

        $status = $result['data']['status'] ?? 'unknown';

        if ($status === 'healthy') {
            $this->info('SignalStack is healthy!');
            $this->table(
                ['Key', 'Value'],
                [
                    ['Status', $status],
                    ['Timestamp', $result['data']['timestamp'] ?? 'N/A'],
                    ['URL', config('signalstack.url')],
                ],
            );

            return self::SUCCESS;
        }

        $this->warn("SignalStack status: {$status}");

        return self::FAILURE;
    }
}
