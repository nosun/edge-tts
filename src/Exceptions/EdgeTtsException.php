<?php

namespace Nosun\EdgeTts\Exceptions;

use Exception;

class EdgeTtsException extends Exception
{
    public static function fromException(Exception $exception): self
    {
        return new self($exception->getMessage(), $exception->getCode(), $exception);
    }

    public static function withMessage(string $message): self
    {
        return new self($message);
    }
}
