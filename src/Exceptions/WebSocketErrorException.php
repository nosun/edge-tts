<?php

namespace Nosun\EdgeTts\Exceptions;

class WebSocketErrorException extends EdgeTtsException
{
    public static function create(string $message = 'WebSocket error occurred.'): self
    {
        return new self($message);
    }
}
