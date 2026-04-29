<?php

namespace Nosun\EdgeTts\Exceptions;

class UnexpectedResponseException extends EdgeTtsException
{
    public static function create(string $message): self
    {
        return new self($message);
    }
}
