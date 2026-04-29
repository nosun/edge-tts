<?php

namespace Nosun\EdgeTts\Facades;

use Illuminate\Support\Facades\Facade;

class EdgeTts extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'edge-tts';
    }
}
