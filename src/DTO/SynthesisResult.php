<?php

namespace Nosun\EdgeTts\DTO;

class SynthesisResult
{
    public function __construct(
        public readonly string $audioData,
        public readonly string $format,
        public readonly int $duration = 0,
        public readonly array $wordBoundaries = []
    ) {}

    public static function fromAudioData(string $audioData, string $format): self
    {
        return new self(
            audioData: $audioData,
            format: $format
        );
    }

    public function saveToFile(string $path): void
    {
        file_put_contents($path, $this->audioData);
    }

    public function getAudioLength(): int
    {
        return strlen($this->audioData);
    }

    public function toBase64(): string
    {
        return base64_encode($this->audioData);
    }
}
