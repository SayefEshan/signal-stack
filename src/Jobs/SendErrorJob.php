<?php

namespace SignalStack\Laravel\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use SignalStack\Laravel\SignalStackClient;

class SendErrorJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [5, 30, 60];

    public function __construct(
        public readonly array $payload,
    ) {}

    public function handle(SignalStackClient $client): void
    {
        $client->sendError($this->payload);
    }
}
