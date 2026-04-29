<?php

namespace Nosun\EdgeTts\Exceptions;

class NetworkException extends EdgeTtsException
{
    public static function connectionFailed(string $message): self
    {
        return new self("WebSocket connection failed: {$message}");
    }

    public static function timeout(): self
    {
        return new self("WebSocket connection timed out");
    }

    public static function requestFailed(string $message): self
    {
        return new self("API request failed: {$message}");
    }
}
