<?php

namespace Nosun\EdgeTts\DTO;

class SynthesisOptions
{
    public const DEFAULT_VOICE = 'en-US-JennyNeural';
    public const DEFAULT_RATE = '+0%';
    public const DEFAULT_PITCH = '+0Hz';
    public const DEFAULT_VOLUME = '+0%';
    public const DEFAULT_FORMAT = 'audio-24khz-48kbitrate-mono-mp3';
    public const DEFAULT_BOUNDARY = 'SentenceBoundary';

    public function __construct(
        public readonly string $text,
        public readonly string $voice = self::DEFAULT_VOICE,
        public readonly string $rate = self::DEFAULT_RATE,
        public readonly string $pitch = self::DEFAULT_PITCH,
        public readonly string $volume = self::DEFAULT_VOLUME,
        public readonly string $format = self::DEFAULT_FORMAT,
        public readonly string $boundary = self::DEFAULT_BOUNDARY
    ) {}

    public static function fromArray(array $options): self
    {
        return new self(
            text: $options['text'],
            voice: $options['voice'] ?? self::DEFAULT_VOICE,
            rate: $options['rate'] ?? self::DEFAULT_RATE,
            pitch: $options['pitch'] ?? self::DEFAULT_PITCH,
            volume: $options['volume'] ?? self::DEFAULT_VOLUME,
            format: $options['format'] ?? self::DEFAULT_FORMAT,
            boundary: $options['boundary'] ?? self::DEFAULT_BOUNDARY
        );
    }

    public function toArray(): array
    {
        return [
            'text' => $this->text,
            'voice' => $this->voice,
            'rate' => $this->rate,
            'pitch' => $this->pitch,
            'volume' => $this->volume,
            'format' => $this->format,
            'boundary' => $this->boundary,
        ];
    }
}
