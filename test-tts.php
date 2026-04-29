<?php
// test-tts.php

require __DIR__ . '/vendor/autoload.php';

use Nosun\EdgeTts\EdgeTts;
use Nosun\EdgeTts\Services\Communicator;
use Nosun\EdgeTts\Services\DRM;

// 基础配置
$config = [
    'default' => [
        'voice' => 'en-US-JennyNeural',
        'rate' => '+0%',
        'pitch' => '+0Hz',
        'volume' => '+0%',
        'format' => 'audio-24khz-48kbitrate-mono-mp3',
    ],
    'websocket' => [
        'timeout' => 30,
        'wss_url' => 'wss://speech.platform.bing.com/consumer/speech/synthesize/readaloud',
        'voices_url' => 'https://speech.platform.bing.com/consumer/speech/synthesize/readaloud/voices/list',
    ],
];

echo "=== 测试 DRM 令牌生成 ===\n";
$token = DRM::generateSecMsGec();
echo "DRM 令牌: {$token}\n";
echo "令牌长度: " . strlen($token) . "\n";

echo "\n=== 测试 MUID 生成 ===\n";
$muid = DRM::generateMuid();
echo "MUID: {$muid}\n";

echo "\n=== 测试文本转语音 ===\n";
$edgeTts = new EdgeTts($config);

try {
    $text = 'Hello, World! This is a test of the Edge TTS service.';
    echo "文本: {$text}\n";
    
    $result = $edgeTts->synthesize($text);
    
    echo "✅ 成功！\n";
    echo "格式: {$result->format}\n";
    echo "大小: " . $result->getAudioLength() . " 字节\n";
    
    // 保存到文件
    $outputFile = __DIR__ . '/test-output.mp3';
    $result->saveToFile($outputFile);
    echo "已保存到: {$outputFile}\n";
    
} catch (\Exception $e) {
    echo "❌ 失败: " . $e->getMessage() . "\n";
    echo "错误类型: " . get_class($e) . "\n";
}