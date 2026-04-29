<?php

namespace Nosun\EdgeTts\Exceptions;

class VoiceNotFoundException extends EdgeTtsException
{
    public static function withName(string $voiceName): self
    {
        return new self("Voice not found: {$voiceName}");
    }

    public static function withLocale(string $locale): self
    {
        return new self("No voices found for locale: {$locale}");
    }
}
