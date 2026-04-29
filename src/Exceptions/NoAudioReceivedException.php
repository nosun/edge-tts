<?php

namespace Nosun\EdgeTts\Exceptions;

class NoAudioReceivedException extends EdgeTtsException
{
    public static function create(string $message = 'No audio was received from the service.'): self
    {
        return new self($message);
    }
}
