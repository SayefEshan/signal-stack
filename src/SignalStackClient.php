<?php

namespace SignalStack\Laravel;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class SignalStackClient
{
    private Client $client;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly int $timeout = 5,
    ) {
        $this->client = new Client([
            'base_uri' => rtrim($this->baseUrl, '/'),
            'timeout' => $this->timeout,
            'headers' => [
                'X-API-Key' => $this->apiKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    public function sendError(array $payload): bool
    {
        try {
            $response = $this->client->post('/api/v1/logger/errors', [
                'json' => $payload,
            ]);

            return $response->getStatusCode() === 201;
        } catch (GuzzleException $e) {
            Log::channel(config('logging.default'))->warning('SignalStack: failed to send error', [
                'exception' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function sendBatch(array $errors): bool
    {
        try {
            $response = $this->client->post('/api/v1/logger/batch', [
                'json' => ['errors' => $errors],
            ]);

            return $response->getStatusCode() === 201;
        } catch (GuzzleException $e) {
            Log::channel(config('logging.default'))->warning('SignalStack: failed to send batch', [
                'exception' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function health(): ?array
    {
        try {
            $response = $this->client->get('/api/v1/logger/health');

            return json_decode($response->getBody()->getContents(), true);
        } catch (GuzzleException $e) {
            Log::channel(config('logging.default'))->warning('SignalStack: health check failed', [
                'exception' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function getClient(): Client
    {
        return $this->client;
    }

    public function setClient(Client $client): void
    {
        $this->client = $client;
    }
}
