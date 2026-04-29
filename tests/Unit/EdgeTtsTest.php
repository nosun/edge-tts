<?php

namespace Nosun\EdgeTts\Tests\Unit;

use Nosun\EdgeTts\EdgeTts;
use Nosun\EdgeTts\Tests\TestCase;

class EdgeTtsTest extends TestCase
{
    protected EdgeTts $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->package = new EdgeTts([
            'default' => [
                'voice' => 'en-US-JennyNeural',
                'rate' => '+0%',
                'pitch' => '+0Hz',
                'volume' => '+0%',
                'format' => 'audio-24khz-96kbitrate-mono-mp3',
            ],
            'storage' => [
                'disk' => 'public',
                'path' => 'edge-tts',
            ],
            'websocket' => [
                'timeout' => 30,
                'wss_url' => 'wss://speech.platform.bing.com/consumer/speech/synthesize/readaloud',
                'voices_url' => 'https://speech.platform.bing.com/consumer/speech/synthesize/readaloud/voices/list',
            ],
        ]);
    }

    public function test_get_config_returns_all_config(): void
    {
        $config = $this->package->getConfig();

        $this->assertIsArray($config);
        $this->assertArrayHasKey('default', $config);
        $this->assertArrayHasKey('storage', $config);
        $this->assertArrayHasKey('websocket', $config);
    }

    public function test_get_config_with_key_returns_value(): void
    {
        $defaultConfig = $this->package->getConfig('default');

        $this->assertIsArray($defaultConfig);
        $this->assertEquals('en-US-JennyNeural', $defaultConfig['voice']);
    }

    public function test_get_config_with_invalid_key_returns_default(): void
    {
        $value = $this->package->getConfig('non_existent_key', 'default_value');

        $this->assertEquals('default_value', $value);
    }

    public function test_get_config_with_invalid_key_returns_null_without_default(): void
    {
        $value = $this->package->getConfig('non_existent_key');

        $this->assertNull($value);
    }
}
