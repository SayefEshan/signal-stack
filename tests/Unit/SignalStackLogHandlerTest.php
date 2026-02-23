<?php

namespace SignalStack\Laravel\Tests\Unit;

use Monolog\Level;
use Orchestra\Testbench\TestCase;
use SignalStack\Laravel\Enums\LogLevel;
use SignalStack\Laravel\Logging\SignalStackLogHandler;
use SignalStack\Laravel\SignalStackServiceProvider;

class SignalStackLogHandlerTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [SignalStackServiceProvider::class];
    }

    public function test_maps_monolog_debug_to_log_level_debug(): void
    {
        $result = SignalStackLogHandler::mapMonologLevel(Level::Debug);
        $this->assertSame(LogLevel::Debug, $result);
    }

    public function test_maps_monolog_info_to_log_level_info(): void
    {
        $result = SignalStackLogHandler::mapMonologLevel(Level::Info);
        $this->assertSame(LogLevel::Info, $result);
    }

    public function test_maps_monolog_notice_to_log_level_notice(): void
    {
        $result = SignalStackLogHandler::mapMonologLevel(Level::Notice);
        $this->assertSame(LogLevel::Notice, $result);
    }

    public function test_maps_monolog_warning_to_log_level_warning(): void
    {
        $result = SignalStackLogHandler::mapMonologLevel(Level::Warning);
        $this->assertSame(LogLevel::Warning, $result);
    }

    public function test_maps_monolog_error_to_log_level_error(): void
    {
        $result = SignalStackLogHandler::mapMonologLevel(Level::Error);
        $this->assertSame(LogLevel::Error, $result);
    }

    public function test_maps_monolog_critical_to_log_level_critical(): void
    {
        $result = SignalStackLogHandler::mapMonologLevel(Level::Critical);
        $this->assertSame(LogLevel::Critical, $result);
    }

    public function test_maps_monolog_alert_to_log_level_alert(): void
    {
        $result = SignalStackLogHandler::mapMonologLevel(Level::Alert);
        $this->assertSame(LogLevel::Alert, $result);
    }

    public function test_maps_monolog_emergency_to_log_level_emergency(): void
    {
        $result = SignalStackLogHandler::mapMonologLevel(Level::Emergency);
        $this->assertSame(LogLevel::Emergency, $result);
    }

    public function test_log_level_severity_ordering(): void
    {
        $this->assertSame(0, LogLevel::Debug->severity());
        $this->assertSame(1, LogLevel::Info->severity());
        $this->assertSame(2, LogLevel::Notice->severity());
        $this->assertSame(3, LogLevel::Warning->severity());
        $this->assertSame(4, LogLevel::Error->severity());
        $this->assertSame(5, LogLevel::Critical->severity());
        $this->assertSame(6, LogLevel::Alert->severity());
        $this->assertSame(7, LogLevel::Emergency->severity());
    }

    public function test_log_level_meets_minimum(): void
    {
        $this->assertTrue(LogLevel::Error->meetsMinimum(LogLevel::Warning));
        $this->assertTrue(LogLevel::Error->meetsMinimum(LogLevel::Error));
        $this->assertFalse(LogLevel::Warning->meetsMinimum(LogLevel::Error));
        $this->assertFalse(LogLevel::Debug->meetsMinimum(LogLevel::Error));
        $this->assertTrue(LogLevel::Emergency->meetsMinimum(LogLevel::Debug));
    }
}
