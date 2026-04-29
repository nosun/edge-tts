<?php

namespace Nosun\EdgeTts\Exceptions;

class SkewAdjustmentException extends EdgeTtsException
{
    public static function create(string $message): self
    {
        return new self($message);
    }
}
