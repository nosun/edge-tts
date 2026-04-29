<?php

namespace Nosun\EdgeTts\DTO;

class Voice
{
    public function __construct(
        public readonly string $name,
        public readonly string $shortName,
        public readonly string $gender,
        public readonly string $locale,
        public readonly string $localeName,
        public readonly string $voiceType,
        public readonly string $status,
        public readonly array $styleList = [],
        public readonly array $secondaryLocaleList = []
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['Name'] ?? $data['name'] ?? '',
            shortName: $data['ShortName'] ?? $data['short_name'] ?? $data['Name'] ?? '',
            gender: $data['Gender'] ?? $data['gender'] ?? 'Unknown',
            locale: $data['Locale'] ?? $data['locale'] ?? '',
            localeName: $data['LocaleName'] ?? $data['locale_name'] ?? $data['Locale'] ?? '',
            voiceType: $data['VoiceType'] ?? $data['voice_type'] ?? 'Neural',
            status: $data['Status'] ?? $data['status'] ?? 'GA',
            styleList: $data['StyleList'] ?? $data['style_list'] ?? [],
            secondaryLocaleList: $data['SecondaryLocaleList'] ?? $data['secondary_locale_list'] ?? []
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'short_name' => $this->shortName,
            'gender' => $this->gender,
            'locale' => $this->locale,
            'locale_name' => $this->localeName,
            'voice_type' => $this->voiceType,
            'status' => $this->status,
            'style_list' => $this->styleList,
            'secondary_locale_list' => $this->secondaryLocaleList,
        ];
    }
}
