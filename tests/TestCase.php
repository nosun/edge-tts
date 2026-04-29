<?php

namespace Nosun\EdgeTts\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Nosun\EdgeTts\EdgeTtsServiceProvider;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            EdgeTtsServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'EdgeTts' => \Nosun\EdgeTts\Facades\EdgeTts::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('edge-tts.default', [
            'voice' => 'en-US-JennyNeural',
            'rate' => '+0%',
            'pitch' => '+0Hz',
            'volume' => '+0%',
            'format' => 'audio-24khz-96kbitrate-mono-mp3',
        ]);
        
        $app['config']->set('edge-tts.storage', [
            'disk' => 'public',
            'path' => 'edge-tts',
        ]);
        
        $app['config']->set('edge-tts.websocket', [
            'timeout' => 30,
            'wss_url' => 'wss://speech.platform.bing.com/consumer/speech/synthesize/readaloud',
            'voices_url' => 'https://speech.platform.bing.com/consumer/speech/synthesize/readaloud/voices/list',
        ]);
    }
}
