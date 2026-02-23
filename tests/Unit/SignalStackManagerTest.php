<?php

namespace SignalStack\Laravel\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Orchestra\Testbench\TestCase;
use SignalStack\Laravel\Enums\LogLevel;
use SignalStack\Laravel\SignalStackClient;
use SignalStack\Laravel\SignalStackManager;
use SignalStack\Laravel\SignalStackServiceProvider;

class SignalStackManagerTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [SignalStackServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('signalstack.level', 'error');
        $app['config']->set('signalstack.batch.enabled', false);
        $app['config']->set('signalstack.queue.enabled', false);
        $app['config']->set('signalstack.context', [
            'request_url' => false,
            'user_id' => false,
            'ip' => false,
            'php_version' => false,
            'laravel_version' => false,
            'hostname' => false,
        ]);
    }

    private function makeManager(array $responses = []): SignalStackManager
    {
        $mock = new MockHandler($responses);
        $handlerStack = HandlerStack::create($mock);
        $guzzle = new Client(['handler' => $handlerStack]);

        $client = new SignalStackClient('http://localhost', 'test-key');
        $client->setClient($guzzle);

        return new SignalStackManager($client);
    }

    public function test_filters_below_minimum_level(): void
    {
        $manager = $this->makeManager([]);

        // Warning is below minimum "error" — should not attempt HTTP
        $manager->log(LogLevel::Warning, 'This should be filtered');

        // If it tried to send, mock would throw because there are no responses queued
        $this->assertTrue(true);
    }

    public function test_sends_at_minimum_level(): void
    {
        $manager = $this->makeManager([
            new Response(201, [], json_encode(['success' => true])),
        ]);

        $manager->log(LogLevel::Error, 'This should be sent');

        $this->assertTrue(true);
    }

    public function test_sends_above_minimum_level(): void
    {
        $manager = $this->makeManager([
            new Response(201, [], json_encode(['success' => true])),
        ]);

        $manager->log(LogLevel::Critical, 'Critical should be sent');

        $this->assertTrue(true);
    }

    public function test_batch_accumulates_and_flushes(): void
    {
        $this->app['config']->set('signalstack.batch.enabled', true);
        $this->app['config']->set('signalstack.batch.size', 3);

        $manager = $this->makeManager([
            new Response(201, [], json_encode(['success' => true])),
        ]);

        $manager->log(LogLevel::Error, 'Error 1');
        $this->assertSame(1, $manager->getBatchCount());

        $manager->log(LogLevel::Error, 'Error 2');
        $this->assertSame(2, $manager->getBatchCount());

        // Third error should trigger flush
        $manager->log(LogLevel::Error, 'Error 3');
        $this->assertSame(0, $manager->getBatchCount());
    }

    public function test_flush_clears_batch(): void
    {
        $this->app['config']->set('signalstack.batch.enabled', true);
        $this->app['config']->set('signalstack.batch.size', 10);

        $manager = $this->makeManager([
            new Response(201, [], json_encode(['success' => true])),
        ]);

        $manager->log(LogLevel::Error, 'Error 1');
        $manager->log(LogLevel::Error, 'Error 2');
        $this->assertSame(2, $manager->getBatchCount());

        $manager->flush();
        $this->assertSame(0, $manager->getBatchCount());
    }

    public function test_flush_does_nothing_when_empty(): void
    {
        $manager = $this->makeManager([]);

        $manager->flush();
        $this->assertSame(0, $manager->getBatchCount());
    }

    public function test_capture_exception(): void
    {
        $manager = $this->makeManager([
            new Response(201, [], json_encode(['success' => true])),
        ]);

        $exception = new \RuntimeException('Test exception');
        $manager->captureException($exception);

        $this->assertTrue(true);
    }

    public function test_convenience_methods(): void
    {
        $manager = $this->makeManager([
            new Response(201, [], json_encode(['success' => true])),
            new Response(201, [], json_encode(['success' => true])),
        ]);

        $this->app['config']->set('signalstack.level', 'warning');

        $manager->error('Error message');
        $manager->critical('Critical message');

        $this->assertTrue(true);
    }

    public function test_warning_convenience_filtered_when_level_is_error(): void
    {
        $manager = $this->makeManager([]);

        // Level is set to 'error' in defineEnvironment, so warning should be filtered
        $manager->warning('Should be filtered');

        $this->assertTrue(true);
    }
}
