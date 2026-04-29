<?php

namespace Nosun\EdgeTts\Exceptions;

class UnknownResponseException extends EdgeTtsException
{
    public static function create(string $message): self
    {
        return new self($message);
    }
}
