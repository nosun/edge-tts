<?php

namespace Nosun\EdgeTts;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Nosun\EdgeTts\DTO\SynthesisOptions;
use Nosun\EdgeTts\DTO\SynthesisResult;
use Nosun\EdgeTts\DTO\Voice;
use Nosun\EdgeTts\Exceptions\EdgeTtsException;
use Nosun\EdgeTts\Exceptions\NetworkException;
use Nosun\EdgeTts\Exceptions\VoiceNotFoundException;
use Nosun\EdgeTts\Services\Communicator;
use Nosun\EdgeTts\Services\VoiceManager;

class EdgeTts
{
    protected array $config;
    protected ?VoiceManager $voiceManager = null;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function synthesize(string $text, array $options = []): SynthesisResult
    {
        $options = $this->mergeOptionsWithDefaults($options);
        $options['text'] = $text;

        $synthesisOptions = SynthesisOptions::fromArray($options);
        $communicator = $this->createCommunicator();

        return $communicator->synthesize($synthesisOptions);
    }

    public function synthesizeToFile(string $text, string $path, array $options = []): string
    {
        $result = $this->synthesize($text, $options);
        $result->saveToFile($path);

        return $path;
    }

    public function synthesizeToStorage(string $text, string $filename, array $options = []): string
    {
        $result = $this->synthesize($text, $options);
        
        $disk = $this->config['storage']['disk'] ?? 'public';
        $path = $this->config['storage']['path'] ?? 'edge-tts';
        $fullPath = $path . '/' . $filename;

        Storage::disk($disk)->put($fullPath, $result->audioData);

        return $fullPath;
    }

    public function stream(string $text, array $options = []): \Generator
    {
        $options = $this->mergeOptionsWithDefaults($options);
        $options['text'] = $text;

        $synthesisOptions = SynthesisOptions::fromArray($options);
        $communicator = $this->createCommunicator();

        return $communicator->synthesizeStream($synthesisOptions);
    }

    /**
     * @return Voice[]
     * @throws NetworkException
     */
    public function voices(): array
    {
        $manager = $this->getVoiceManager();
        return $manager->all();
    }

    public function getVoice(string $name): ?Voice
    {
        $manager = $this->getVoiceManager();
        return $manager->findByName($name);
    }

    /**
     * @return Voice[]
     * @throws NetworkException
     */
    public function voicesByLocale(string $locale): array
    {
        $manager = $this->getVoiceManager();
        return $manager->findByLocale($locale);
    }

    /**
     * @return Voice[]
     * @throws NetworkException
     */
    public function voicesByGender(string $gender): array
    {
        $manager = $this->getVoiceManager();
        return $manager->findByGender($gender);
    }

    /**
     * @return string[]
     * @throws NetworkException
     */
    public function getLocales(): array
    {
        $manager = $this->getVoiceManager();
        return $manager->getLocales();
    }

    public function voiceExists(string $name): bool
    {
        $manager = $this->getVoiceManager();
        return $manager->exists($name);
    }

    private function mergeOptionsWithDefaults(array $options): array
    {
        $defaults = $this->config['default'] ?? [];

        return array_merge([
            'voice' => $defaults['voice'] ?? SynthesisOptions::DEFAULT_VOICE,
            'rate' => $defaults['rate'] ?? SynthesisOptions::DEFAULT_RATE,
            'pitch' => $defaults['pitch'] ?? SynthesisOptions::DEFAULT_PITCH,
            'volume' => $defaults['volume'] ?? SynthesisOptions::DEFAULT_VOLUME,
            'format' => $defaults['format'] ?? SynthesisOptions::DEFAULT_FORMAT,
        ], $options);
    }

    private function createCommunicator(): Communicator
    {
        $wssUrl = $this->config['websocket']['wss_url'] ?? Communicator::WSS_URL;
        $timeout = $this->config['websocket']['timeout'] ?? 30;

        return new Communicator($wssUrl, $timeout);
    }

    private function getVoiceManager(): VoiceManager
    {
        if ($this->voiceManager === null) {
            $voiceData = $this->fetchVoiceList();
            $this->voiceManager = new VoiceManager($voiceData);
        }

        return $this->voiceManager;
    }

    /**
     * @throws NetworkException
     */
    private function fetchVoiceList(): array
    {
        $voicesUrl = $this->config['websocket']['voices_url'] 
            ?? 'https://speech.platform.bing.com/consumer/speech/synthesize/readaloud/voices/list';

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0',
            ])->get($voicesUrl);

            if (!$response->successful()) {
                throw NetworkException::requestFailed(
                    'Failed to fetch voice list: ' . $response->status()
                );
            }

            return $response->json();
        } catch (\Exception $e) {
            throw NetworkException::requestFailed($e->getMessage());
        }
    }

    public function getConfig(string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->config;
        }

        return $this->config[$key] ?? $default;
    }
}
