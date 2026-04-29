<?php

namespace Nosun\EdgeTts\Services;

use Nosun\EdgeTts\DTO\SynthesisOptions;
use Nosun\EdgeTts\DTO\SynthesisResult;
use Nosun\EdgeTts\Exceptions\NetworkException;
use Nosun\EdgeTts\Exceptions\NoAudioReceivedException;
use Nosun\EdgeTts\Exceptions\UnexpectedResponseException;
use Nosun\EdgeTts\Exceptions\UnknownResponseException;
use Nosun\EdgeTts\Exceptions\WebSocketErrorException;
use WebSocket\Client;
use WebSocket\Exception\ConnectionException;

class Communicator
{
    private const TRUSTED_CLIENT_TOKEN = '6A5AA1D4EAFF4E9FB37E23D68491D6F4';
    private const WSS_URL = 'wss://speech.platform.bing.com/consumer/speech/synthesize/readaloud';
    private const SEC_MS_GEC_VERSION = '1-143.0.3650.75';
    private const CHROMIUM_MAJOR_VERSION = '143';
    
    private const TICKS_PER_SECOND = 10000000;
    private const MP3_BITRATE_BPS = 48000;

    private string $wssUrl;
    private int $timeout;
    private array $state;

    public function __construct(string $wssUrl = self::WSS_URL, int $timeout = 30)
    {
        $this->wssUrl = $wssUrl;
        $this->timeout = $timeout;
        $this->resetState();
    }
    
    private function resetState(): void
    {
        $this->state = [
            'partial_text' => '',
            'offset_compensation' => 0,
            'last_duration_offset' => 0,
            'stream_was_called' => false,
            'chunk_audio_bytes' => 0,
            'cumulative_audio_bytes' => 0,
        ];
    }

    private function generateConnectionId(): string
    {
        return bin2hex(random_bytes(16));
    }

    private function buildWebSocketUrl(string $connectionId): string
    {
        $secMsGec = DRM::generateSecMsGec();

        $params = http_build_query([
            'TrustedClientToken' => self::TRUSTED_CLIENT_TOKEN,
            'ConnectionId' => $connectionId,
            'Sec-MS-GEC' => $secMsGec,
            'Sec-MS-GEC-Version' => self::SEC_MS_GEC_VERSION,
        ]);

        return $this->wssUrl . '/edge/v1?' . $params;
    }
    
    private function getDefaultHeaders(): array
    {
        return [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 ' .
                '(KHTML, like Gecko) Chrome/' . self::CHROMIUM_MAJOR_VERSION . '.0.0.0 ' .
                'Safari/537.36 Edg/' . self::CHROMIUM_MAJOR_VERSION . '.0.0.0',
            'Accept-Encoding' => 'gzip, deflate, br, zstd',
            'Accept-Language' => 'en-US,en;q=0.9',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'no-cache',
            'Origin' => 'chrome-extension://jdiccldimpdaibmpdkjnbmckianbfold',
            'Sec-WebSocket-Version' => '13',
        ];
    }

    private function buildTurnStartMessage(bool $wordBoundary = false): string
    {
        $wd = $wordBoundary ? 'true' : 'false';
        $sq = $wordBoundary ? 'false' : 'true';
        
        $message = [
            'context' => [
                'synthesis' => [
                    'audio' => [
                        'metadataoptions' => [
                            'sentenceBoundaryEnabled' => $sq,
                            'wordBoundaryEnabled' => $wd,
                        ],
                        'outputFormat' => 'audio-24khz-48kbitrate-mono-mp3',
                    ],
                ],
            ],
        ];

        return 'X-Timestamp:' . $this->dateToString() . "\r\n" .
               'Content-Type:application/json; charset=utf-8' . "\r\n" .
               'Path:speech.config' . "\r\n" .
               "\r\n" .
               json_encode($message);
    }

    private function buildSSMLMessage(string $requestId, string $ssml): string
    {
        return 'X-RequestId:' . $requestId . "\r\n" .
               'Content-Type:application/ssml+xml' . "\r\n" .
               'X-Timestamp:' . $this->dateToString() . 'Z' . "\r\n" .
               'Path:ssml' . "\r\n" .
               "\r\n" .
               $ssml;
    }
    
    private function dateToString(): string
    {
        return gmdate('D M d Y H:i:s', time()) . ' GMT+0000 (Coordinated Universal Time)';
    }

    private function parseBinaryMessage(string $data): ?array
    {
        if (strlen($data) < 2) {
            return null;
        }
        
        $headerLength = (ord($data[0]) << 8) | ord($data[1]);
        
        if ($headerLength + 2 > strlen($data)) {
            return null;
        }

        $header = substr($data, 2, $headerLength);
        $payload = substr($data, 2 + $headerLength);

        $parameters = [];
        $lines = explode("\r\n", $header);
        foreach ($lines as $line) {
            if (strpos($line, ':') !== false) {
                [$key, $value] = explode(':', $line, 2);
                $parameters[trim($key)] = trim($value);
            }
        }

        return [
            'parameters' => $parameters,
            'payload' => $payload,
        ];
    }
    
    private function parseTextMessage(string $content): ?array
    {
        $headerEnd = strpos($content, "\r\n\r\n");
        if ($headerEnd === false) {
            return null;
        }
        
        $header = substr($content, 0, $headerEnd);
        $data = substr($content, $headerEnd + 4);
        
        $parameters = [];
        $lines = explode("\r\n", $header);
        foreach ($lines as $line) {
            if (strpos($line, ':') !== false) {
                [$key, $value] = explode(':', $line, 2);
                $parameters[trim($key)] = trim($value);
            }
        }
        
        return [
            'parameters' => $parameters,
            'data' => $data,
        ];
    }
    
    private function parseMetadata(string $data): array
    {
        $metadata = json_decode($data, true);
        
        if (!isset($metadata['Metadata'])) {
            throw UnexpectedResponseException::create("Invalid metadata format: missing 'Metadata' key");
        }
        
        foreach ($metadata['Metadata'] as $metaObj) {
            $metaType = $metaObj['Type'] ?? '';
            
            if (in_array($metaType, ['WordBoundary', 'SentenceBoundary'])) {
                $currentOffset = ($metaObj['Data']['Offset'] ?? 0) + $this->state['offset_compensation'];
                $currentDuration = $metaObj['Data']['Duration'] ?? 0;
                $text = $metaObj['Data']['text']['Text'] ?? '';
                
                return [
                    'type' => $metaType,
                    'offset' => $currentOffset,
                    'duration' => $currentDuration,
                    'text' => htmlspecialchars_decode($text),
                ];
            }
            
            if ($metaType === 'SessionEnd') {
                continue;
            }
            
            throw UnknownResponseException::create("Unknown metadata type: {$metaType}");
        }
        
        throw UnexpectedResponseException::create("No WordBoundary metadata found");
    }
    
    private function compensateOffset(): void
    {
        $this->state['cumulative_audio_bytes'] += $this->state['chunk_audio_bytes'];
        $this->state['offset_compensation'] = (
            $this->state['cumulative_audio_bytes']
            * 8
            * self::TICKS_PER_SECOND
            / self::MP3_BITRATE_BPS
        );
        $this->state['chunk_audio_bytes'] = 0;
    }

    public function synthesize(SynthesisOptions $options): SynthesisResult
    {
        $audioData = '';

        foreach ($this->synthesizeStream($options) as $chunk) {
            if ($chunk['type'] === 'audio') {
                $audioData .= $chunk['data'];
            }
        }

        return SynthesisResult::fromAudioData($audioData, $options->format);
    }

    public function synthesizeStream(SynthesisOptions $options): \Generator
    {
        if ($this->state['stream_was_called']) {
            throw new \RuntimeException("stream can only be called once.");
        }
        $this->state['stream_was_called'] = true;
        
        $cleanedText = TextProcessor::removeIncompatibleCharacters($options->text);
        $escapedText = htmlspecialchars($cleanedText, ENT_QUOTES | ENT_XML1, 'UTF-8');
        
        $texts = TextProcessor::splitTextByByteLength($escapedText, 4096);
        
        foreach ($texts as $this->state['partial_text']) {
            $this->state['chunk_audio_bytes'] = 0;
            $retryCount = 0;
            $maxRetries = 1;
            
            while ($retryCount <= $maxRetries) {
                try {
                    yield from $this->processTextChunk($options);
                    break;
                } catch (\Exception $e) {
                    if ($retryCount < $maxRetries && $this->isPotentialClockSkewError($e)) {
                        $retryCount++;
                        DRM::resetClockSkew();
                        continue;
                    }
                    throw $e;
                }
            }
        }
    }
    
    private function isPotentialClockSkewError(\Exception $e): bool
    {
        $message = $e->getMessage();
        return strpos($message, '403') !== false || 
               strpos($message, 'Forbidden') !== false ||
               strpos($message, 'authentication') !== false;
    }
    
    private function processTextChunk(SynthesisOptions $options): \Generator
    {
        $connectionId = $this->generateConnectionId();
        $requestId = $this->generateConnectionId();
        $url = $this->buildWebSocketUrl($connectionId);

        $ssmlBuilder = new SSMLBuilder();
        $ssml = $ssmlBuilder
            ->text($this->state['partial_text'])
            ->voice($options->voice)
            ->rate($options->rate)
            ->pitch($options->pitch)
            ->volume($options->volume)
            ->build();

        try {
            $headers = DRM::headersWithMuid($this->getDefaultHeaders());
            
            $client = new Client($url, [
                'timeout' => $this->timeout,
                'headers' => $headers,
                'return_obj' => true,
            ]);

            $turnStartMessage = $this->buildTurnStartMessage(
                $options->boundary === 'WordBoundary'
            );
            $client->text($turnStartMessage);

            $ssmlMessage = $this->buildSSMLMessage($requestId, $ssml);
            $client->text($ssmlMessage);

            $audioWasReceived = false;

            while (true) {
                $message = $client->receive();

                if ($message === null) {
                    break;
                }

                if ($message->getOpcode() === 'binary') {
                    $parsed = $this->parseBinaryMessage($message->getContent());
                    
                    if ($parsed === null) {
                        continue;
                    }

                    $path = $parsed['parameters']['Path'] ?? '';
                    
                    if ($path === 'audio') {
                        $contentType = $parsed['parameters']['Content-Type'] ?? null;
                        
                        if ($contentType !== 'audio/mpeg' && $contentType !== null) {
                            throw UnexpectedResponseException::create(
                                "Received binary message, but with an unexpected Content-Type: {$contentType}"
                            );
                        }
                        
                        if ($contentType === null) {
                            if (strlen($parsed['payload']) === 0) {
                                continue;
                            }
                            throw UnexpectedResponseException::create(
                                "Received binary message with no Content-Type, but with data."
                            );
                        }
                        
                        if (strlen($parsed['payload']) === 0) {
                            throw UnexpectedResponseException::create(
                                "Received binary message, but it is missing the audio data."
                            );
                        }
                        
                        $audioWasReceived = true;
                        $this->state['chunk_audio_bytes'] += strlen($parsed['payload']);
                        yield [
                            'type' => 'audio',
                            'data' => $parsed['payload'],
                        ];
                    }
                } elseif ($message->getOpcode() === 'text') {
                    $content = $message->getContent();
                    $parsed = $this->parseTextMessage($content);
                    
                    if ($parsed === null) {
                        continue;
                    }
                    
                    $path = $parsed['parameters']['Path'] ?? '';
                    
                    if ($path === 'audio.metadata') {
                        try {
                            $parsedMetadata = $this->parseMetadata($parsed['data']);
                            yield $parsedMetadata;
                            
                            $this->state['last_duration_offset'] = (
                                $parsedMetadata['offset'] + $parsedMetadata['duration']
                            );
                        } catch (UnexpectedResponseException $e) {
                            continue;
                        }
                    } elseif ($path === 'turn.end') {
                        $this->compensateOffset();
                        break;
                    } elseif (!in_array($path, ['response', 'turn.start'])) {
                        throw UnknownResponseException::create("Unknown path received: {$path}");
                    }
                }
            }

            $client->close();
            
            if (!$audioWasReceived) {
                throw NoAudioReceivedException::create(
                    "No audio was received. Please verify that your parameters are correct."
                );
            }
        } catch (ConnectionException $e) {
            throw NetworkException::connectionFailed($e->getMessage());
        } catch (\Exception $e) {
            if ($e instanceof NetworkException || 
                $e instanceof NoAudioReceivedException ||
                $e instanceof UnexpectedResponseException ||
                $e instanceof UnknownResponseException) {
                throw $e;
            }
            throw NetworkException::requestFailed($e->getMessage());
        }
    }
}
