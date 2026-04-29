<?php

namespace Nosun\EdgeTts\Tests\Feature;

use Nosun\EdgeTts\Facades\EdgeTts;
use Nosun\EdgeTts\EdgeTts as EdgeTtsClass;
use Nosun\EdgeTts\Tests\TestCase;

class EdgeTtsFacadeTest extends TestCase
{
    public function test_service_container_binding(): void
    {
        $instance = $this->app->make('edge-tts');

        $this->assertInstanceOf(EdgeTtsClass::class, $instance);
    }

    public function test_singleton_binding(): void
    {
        $instance1 = $this->app->make('edge-tts');
        $instance2 = $this->app->make('edge-tts');

        $this->assertSame($instance1, $instance2);
    }

    public function test_alias_binding(): void
    {
        $instance = $this->app->make(EdgeTtsClass::class);

        $this->assertInstanceOf(EdgeTtsClass::class, $instance);
    }

    public function test_config_is_loaded(): void
    {
        $config = config('edge-tts.default');
        
        $this->assertIsArray($config);
        $this->assertEquals('en-US-JennyNeural', $config['voice']);
        $this->assertEquals('+0%', $config['rate']);
    }

    public function test_get_config_through_facade(): void
    {
        $config = EdgeTts::getConfig();

        $this->assertIsArray($config);
        $this->assertArrayHasKey('default', $config);
    }

    public function test_storage_config_is_loaded(): void
    {
        $storageConfig = config('edge-tts.storage');
        
        $this->assertIsArray($storageConfig);
        $this->assertEquals('public', $storageConfig['disk']);
        $this->assertEquals('edge-tts', $storageConfig['path']);
    }

    public function test_websocket_config_is_loaded(): void
    {
        $websocketConfig = config('edge-tts.websocket');
        
        $this->assertIsArray($websocketConfig);
        $this->assertEquals(30, $websocketConfig['timeout']);
        $this->assertStringContainsString('wss://', $websocketConfig['wss_url']);
    }
}
