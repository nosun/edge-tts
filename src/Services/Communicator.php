<?php

namespace Nosun\EdgeTts\Services;

use Nosun\EdgeTts\DTO\SynthesisOptions;
use Nosun\EdgeTts\DTO\SynthesisResult;
use Nosun\EdgeTts\Exceptions\NetworkException;
use WebSocket\Client;
use WebSocket\Exception\ConnectionException;

class Communicator
{
    private const TRUSTED_CLIENT_TOKEN = '6A5AA1D4EAFF4E9FB37E23D68491D6F';
    private const WSS_URL = 'wss://speech.platform.bing.com/consumer/speech/synthesize/readaloud';
    private const SEC_MS_GEC_VERSION = '1-0';
    private const X_TRACE_ID_LENGTH = 32;

    private string $wssUrl;
    private int $timeout;

    public function __construct(string $wssUrl = self::WSS_URL, int $timeout = 30)
    {
        $this->wssUrl = $wssUrl;
        $this->timeout = $timeout;
    }

    private function generateConnectionId(): string
    {
        return strtoupper(bin2hex(random_bytes(16)));
    }

    private function generateTraceId(): string
    {
        return strtoupper(bin2hex(random_bytes(16)));
    }

    private function buildWebSocketUrl(string $connectionId): string
    {
        $secMsGec = DRM::generateSecMsGec();
        $traceId = $this->generateTraceId();

        $params = http_build_query([
            'trustedclienttoken' => self::TRUSTED_CLIENT_TOKEN,
            'ConnectionId' => $connectionId,
            'Sec-MS-GEC' => $secMsGec,
            'Sec-MS-GEC-Version' => self::SEC_MS_GEC_VERSION,
        ]);

        return $this->wssUrl . '?' . $params;
    }

    private function buildTurnStartMessage(string $requestId, string $connectionId): string
    {
        $message = [
            'context' => [
                'synthesis' => [
                    'audio' => [
                        'metadataoptions' => [
                            'sentenceBoundaryEnabled' => false,
                            'wordBoundaryEnabled' => false,
                        ],
                        'outputFormat' => 'audio-24khz-96kbitrate-mono-mp3',
                    ],
                    'language' => [
                        'autoDetection' => false,
                    ],
                ],
            ],
        ];

        return 'Path: speech.config' . "\r\n" .
               'Content-Type: application/json; charset=utf-8' . "\r\n" .
               'X-RequestId: ' . $requestId . "\r\n" .
               "\r\n" .
               json_encode($message);
    }

    private function buildSSMLMessage(string $requestId, string $ssml): string
    {
        return 'Path: ssml' . "\r\n" .
               'Content-Type: application/ssml+xml' . "\r\n" .
               'X-RequestId: ' . $requestId . "\r\n" .
               "\r\n" .
               $ssml;
    }

    private function parseBinaryMessage(string $data): ?array
    {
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
        $connectionId = $this->generateConnectionId();
        $requestId = $this->generateConnectionId();
        $url = $this->buildWebSocketUrl($connectionId);

        $ssmlBuilder = new SSMLBuilder();
        $ssml = $ssmlBuilder
            ->text($options->text)
            ->voice($options->voice)
            ->rate($options->rate)
            ->pitch($options->pitch)
            ->volume($options->volume)
            ->build();

        try {
            $client = new Client($url, [
                'timeout' => $this->timeout,
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0',
                ],
            ]);

            $turnStartMessage = $this->buildTurnStartMessage($requestId, $connectionId);
            $client->text($turnStartMessage);

            $ssmlMessage = $this->buildSSMLMessage($requestId, $ssml);
            $client->text($ssmlMessage);

            while (true) {
                $message = $client->receive();

                if ($message === null) {
                    break;
                }

                if ($message->isBinary()) {
                    $parsed = $this->parseBinaryMessage($message->getContent());
                    
                    if ($parsed === null) {
                        continue;
                    }

                    $path = $parsed['parameters']['Path'] ?? '';
                    
                    if ($path === 'audio') {
                        yield [
                            'type' => 'audio',
                            'data' => $parsed['payload'],
                        ];
                    } elseif ($path === 'turn.end') {
                        break;
                    }
                } elseif ($message->isText()) {
                    $content = $message->getContent();
                    
                    if (str_contains($content, 'Path: turn.end')) {
                        break;
                    }
                    
                    if (str_contains($content, 'Path: audio.metadata')) {
                        continue;
                    }
                }
            }

            $client->close();
        } catch (ConnectionException $e) {
            throw NetworkException::connectionFailed($e->getMessage());
        } catch (\Exception $e) {
            throw NetworkException::requestFailed($e->getMessage());
        }
    }
}
