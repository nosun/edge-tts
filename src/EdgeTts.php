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
    protected bool $usingFallbackVoices = false;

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

    public function isUsingFallbackVoices(): bool
    {
        return $this->usingFallbackVoices;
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

    private function fetchVoiceList(): array
    {
        $voicesUrl = $this->config['websocket']['voices_url'] 
            ?? 'https://speech.platform.bing.com/consumer/speech/synthesize/readaloud/voices/list';

        $cacheEnabled = $this->config['cache']['enabled'] ?? true;
        $cacheTtl = $this->config['cache']['ttl'] ?? 86400;
        $fallbackEnabled = $this->config['fallback']['enabled'] ?? true;

        $cacheKey = 'edge_tts_voices_list';

        if ($cacheEnabled && function_exists('cache')) {
            $cached = cache($cacheKey);
            if ($cached !== null && is_array($cached)) {
                return $cached;
            }
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0',
                'Accept' => 'application/json',
                'Accept-Language' => 'en-US,en;q=0.9',
            ])->get($voicesUrl);

            if (!$response->successful()) {
                $statusCode = $response->status();
                $errorMessage = $this->getErrorMessageForStatusCode($statusCode);
                throw NetworkException::requestFailed(
                    "API request failed: {$errorMessage} (HTTP {$statusCode})"
                );
            }

            $voiceData = $response->json();

            if (!is_array($voiceData) || empty($voiceData)) {
                throw NetworkException::requestFailed(
                    'API returned empty or invalid voice list'
                );
            }

            if ($cacheEnabled && function_exists('cache')) {
                cache()->put($cacheKey, $voiceData, now()->addSeconds($cacheTtl));
            }

            return $voiceData;
        } catch (NetworkException $e) {
            if ($fallbackEnabled) {
                $fallbackVoices = $this->loadFallbackVoices();
                if (!empty($fallbackVoices)) {
                    $this->usingFallbackVoices = true;
                    return $fallbackVoices;
                }
            }
            throw $e;
        } catch (\Exception $e) {
            if ($fallbackEnabled) {
                $fallbackVoices = $this->loadFallbackVoices();
                if (!empty($fallbackVoices)) {
                    $this->usingFallbackVoices = true;
                    return $fallbackVoices;
                }
            }
            throw NetworkException::requestFailed($e->getMessage());
        }
    }

    private function getErrorMessageForStatusCode(int $statusCode): string
    {
        $messages = [
            400 => 'Bad Request - The request was malformed',
            401 => 'Unauthorized - Authentication required. The API may have changed or requires additional headers.',
            403 => 'Forbidden - Access denied. The API may have blocked the request.',
            404 => 'Not Found - The voices endpoint URL may have changed.',
            429 => 'Too Many Requests - Rate limit exceeded. Please try again later.',
            500 => 'Internal Server Error - Microsoft API is experiencing issues.',
            502 => 'Bad Gateway - Microsoft API is down or unreachable.',
            503 => 'Service Unavailable - Microsoft API is temporarily unavailable.',
        ];

        return $messages[$statusCode] ?? "HTTP Error {$statusCode}";
    }

    private function loadFallbackVoices(): array
    {
        $fallbackFile = __DIR__ . '/Resources/voices.php';

        if (file_exists($fallbackFile)) {
            $voices = include $fallbackFile;
            if (is_array($voices) && !empty($voices)) {
                return $voices;
            }
        }

        return $this->getBuiltInVoices();
    }

    private function getBuiltInVoices(): array
    {
        return [
            [
                'Name' => 'Microsoft Server Speech Text to Speech Voice (zh-CN, XiaoxiaoNeural)',
                'ShortName' => 'zh-CN-XiaoxiaoNeural',
                'Gender' => 'Female',
                'Locale' => 'zh-CN',
                'LocaleName' => 'Chinese (Mandarin, Simplified)',
                'VoiceType' => 'Neural',
                'Status' => 'GA',
                'StyleList' => [],
                'SecondaryLocaleList' => [],
            ],
            [
                'Name' => 'Microsoft Server Speech Text to Speech Voice (zh-CN, YunxiNeural)',
                'ShortName' => 'zh-CN-YunxiNeural',
                'Gender' => 'Male',
                'Locale' => 'zh-CN',
                'LocaleName' => 'Chinese (Mandarin, Simplified)',
                'VoiceType' => 'Neural',
                'Status' => 'GA',
                'StyleList' => [],
                'SecondaryLocaleList' => [],
            ],
            [
                'Name' => 'Microsoft Server Speech Text to Speech Voice (en-US, JennyNeural)',
                'ShortName' => 'en-US-JennyNeural',
                'Gender' => 'Female',
                'Locale' => 'en-US',
                'LocaleName' => 'English (United States)',
                'VoiceType' => 'Neural',
                'Status' => 'GA',
                'StyleList' => [],
                'SecondaryLocaleList' => [],
            ],
            [
                'Name' => 'Microsoft Server Speech Text to Speech Voice (en-US, GuyNeural)',
                'ShortName' => 'en-US-GuyNeural',
                'Gender' => 'Male',
                'Locale' => 'en-US',
                'LocaleName' => 'English (United States)',
                'VoiceType' => 'Neural',
                'Status' => 'GA',
                'StyleList' => [],
                'SecondaryLocaleList' => [],
            ],
        ];
    }

    public function getConfig(string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->config;
        }

        return $this->config[$key] ?? $default;
    }
}
