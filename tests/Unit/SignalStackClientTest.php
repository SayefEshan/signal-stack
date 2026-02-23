<?php

namespace SignalStack\Laravel\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Orchestra\Testbench\TestCase;
use SignalStack\Laravel\SignalStackClient;
use SignalStack\Laravel\SignalStackServiceProvider;

class SignalStackClientTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [SignalStackServiceProvider::class];
    }

    private function makeClientWithMock(array $responses): SignalStackClient
    {
        $mock = new MockHandler($responses);
        $handlerStack = HandlerStack::create($mock);
        $guzzle = new Client(['handler' => $handlerStack]);

        $client = new SignalStackClient('http://localhost', 'test-key');
        $client->setClient($guzzle);

        return $client;
    }

    public function test_send_error_returns_true_on_success(): void
    {
        $client = $this->makeClientWithMock([
            new Response(201, [], json_encode(['success' => true])),
        ]);

        $result = $client->sendError([
            'message' => 'Test error',
            'level' => 'error',
        ]);

        $this->assertTrue($result);
    }

    public function test_send_error_returns_false_on_failure(): void
    {
        $client = $this->makeClientWithMock([
            new Response(500, [], json_encode(['error' => 'Server error'])),
        ]);

        $result = $client->sendError([
            'message' => 'Test error',
            'level' => 'error',
        ]);

        $this->assertFalse($result);
    }

    public function test_send_batch_returns_true_on_success(): void
    {
        $client = $this->makeClientWithMock([
            new Response(201, [], json_encode(['success' => true])),
        ]);

        $result = $client->sendBatch([
            ['message' => 'Error 1', 'level' => 'error'],
            ['message' => 'Error 2', 'level' => 'warning'],
        ]);

        $this->assertTrue($result);
    }

    public function test_send_batch_returns_false_on_failure(): void
    {
        $client = $this->makeClientWithMock([
            new Response(422, [], json_encode(['error' => 'Validation failed'])),
        ]);

        $result = $client->sendBatch([
            ['message' => 'Error 1', 'level' => 'error'],
        ]);

        $this->assertFalse($result);
    }

    public function test_health_returns_array_on_success(): void
    {
        $body = ['success' => true, 'data' => ['status' => 'healthy']];
        $client = $this->makeClientWithMock([
            new Response(200, [], json_encode($body)),
        ]);

        $result = $client->health();

        $this->assertIsArray($result);
        $this->assertEquals('healthy', $result['data']['status']);
    }

    public function test_health_returns_null_on_failure(): void
    {
        $client = $this->makeClientWithMock([
            new Response(500),
        ]);

        // health() catches GuzzleException, but a 500 doesn't throw by default
        // Let's test with a connection error scenario
        $mock = new MockHandler([
            new \GuzzleHttp\Exception\ConnectException('Connection refused', new \GuzzleHttp\Psr7\Request('GET', '/api/v1/logger/health')),
        ]);
        $handlerStack = HandlerStack::create($mock);
        $guzzle = new Client(['handler' => $handlerStack]);

        $client = new SignalStackClient('http://localhost', 'test-key');
        $client->setClient($guzzle);

        $result = $client->health();

        $this->assertNull($result);
    }
}
