<?php

namespace Nosun\EdgeTts\Services;

class SSMLBuilder
{
    private string $text = '';
    private string $voice = 'en-US-JennyNeural';
    private string $rate = '+0%';
    private string $pitch = '+0Hz';
    private string $volume = '+0%';

    public function text(string $text): self
    {
        $this->text = $text;
        return $this;
    }

    public function voice(string $voice): self
    {
        $this->voice = $voice;
        return $this;
    }

    public function rate(string $rate): self
    {
        $this->rate = $rate;
        return $this;
    }

    public function pitch(string $pitch): self
    {
        $this->pitch = $pitch;
        return $this;
    }

    public function volume(string $volume): self
    {
        $this->volume = $volume;
        return $this;
    }

    private function escapeXml(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function inferLocaleFromVoice(string $voice): string
    {
        $patterns = [
            '/^zh-CN/',
            '/^zh-TW/',
            '/^zh-HK/',
            '/^en-US/',
            '/^en-GB/',
            '/^en-AU/',
            '/^en-CA/',
            '/^fr-FR/',
            '/^fr-CA/',
            '/^de-DE/',
            '/^ja-JP/',
            '/^ko-KR/',
            '/^es-ES/',
            '/^es-MX/',
            '/^pt-BR/',
            '/^pt-PT/',
            '/^it-IT/',
            '/^ru-RU/',
            '/^ar-SA/',
            '/^hi-IN/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $voice, $matches)) {
                return $matches[0];
            }
        }

        return 'en-US';
    }

    public function build(): string
    {
        $locale = $this->inferLocaleFromVoice($this->voice);
        $escapedText = $this->escapeXml($this->text);

        return <<<SSML
<speak version="1.0" xmlns="http://www.w3.org/2001/10/synthesis" xml:lang="{$locale}">
    <voice name="{$this->voice}">
        <prosody rate="{$this->rate}" pitch="{$this->pitch}" volume="{$this->volume}">
            {$escapedText}
        </prosody>
    </voice>
</speak>
SSML;
    }
}
