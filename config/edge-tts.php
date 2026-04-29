<?php

use Nosun\EdgeTts\DTO\SynthesisOptions;

return [
    'default' => [
        'voice' => SynthesisOptions::DEFAULT_VOICE,
        'rate' => SynthesisOptions::DEFAULT_RATE,
        'pitch' => SynthesisOptions::DEFAULT_PITCH,
        'volume' => SynthesisOptions::DEFAULT_VOLUME,
        'format' => SynthesisOptions::DEFAULT_FORMAT,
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
];
