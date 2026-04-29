<?php

return [
    'default' => [
        'voice' => Nosun\EdgeTts\DTO\SynthesisOptions::DEFAULT_VOICE,
        'rate' => Nosun\EdgeTts\DTO\SynthesisOptions::DEFAULT_RATE,
        'pitch' => Nosun\EdgeTts\DTO\SynthesisOptions::DEFAULT_PITCH,
        'volume' => Nosun\EdgeTts\DTO\SynthesisOptions::DEFAULT_VOLUME,
        'format' => Nosun\EdgeTts\DTO\SynthesisOptions::DEFAULT_FORMAT,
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

    'cache' => [
        'enabled' => true,
        'ttl' => 86400,
    ],

    'fallback' => [
        'enabled' => true,
    ],
];
