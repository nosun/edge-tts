<?php

namespace Nosun\EdgeTts\Services;

use Nosun\EdgeTts\DTO\Voice;
use Nosun\EdgeTts\Exceptions\VoiceNotFoundException;

class VoiceManager
{
    /**
     * @var Voice[]
     */
    private array $voices = [];

    /**
     * @param array $voiceData Array of voice data from API response
     */
    public function __construct(array $voiceData = [])
    {
        foreach ($voiceData as $data) {
            $this->voices[] = Voice::fromArray($data);
        }
    }

    /**
     * Get all voices
     *
     * @return Voice[]
     */
    public function all(): array
    {
        return $this->voices;
    }

    /**
     * Find voices by locale (e.g., 'en-US', 'zh-CN')
     *
     * @param string $locale
     * @return Voice[]
     */
    public function findByLocale(string $locale): array
    {
        return array_values(array_filter(
            $this->voices,
            fn(Voice $voice) => strtolower($voice->locale) === strtolower($locale)
        ));
    }

    /**
     * Find a voice by its short name (e.g., 'en-US-JennyNeural')
     *
     * @param string $name
     * @return Voice|null
     */
    public function findByName(string $name): ?Voice
    {
        foreach ($this->voices as $voice) {
            if (strtolower($voice->shortName) === strtolower($name)) {
                return $voice;
            }
        }

        return null;
    }

    /**
     * Find voices by gender (Male, Female)
     *
     * @param string $gender
     * @return Voice[]
     */
    public function findByGender(string $gender): array
    {
        return array_values(array_filter(
            $this->voices,
            fn(Voice $voice) => strtolower($voice->gender) === strtolower($gender)
        ));
    }

    /**
     * Check if a voice exists
     *
     * @param string $name
     * @return bool
     */
    public function exists(string $name): bool
    {
        return $this->findByName($name) !== null;
    }

    /**
     * Get all unique locales
     *
     * @return string[]
     */
    public function getLocales(): array
    {
        $locales = array_map(
            fn(Voice $voice) => $voice->locale,
            $this->voices
        );

        return array_unique($locales);
    }
}
