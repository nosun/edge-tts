<?php

namespace Nosun\EdgeTts\Commands;

use Illuminate\Console\Command;
use Nosun\EdgeTts\Facades\EdgeTts;

class ListVoicesCommand extends Command
{
    protected $signature = 'edge-tts:voices
                            {--locale= : Filter by locale (e.g., en-US, zh-CN)}
                            {--gender= : Filter by gender (Male, Female)}
                            {--no-fallback : Do not use fallback voices if API fails}';

    protected $description = 'List available voices for Microsoft Edge TTS';

    public function handle(): void
    {
        $this->info('Fetching available voices...');

        try {
            $voices = $this->getVoices();

            if (empty($voices)) {
                $this->warn('No voices found with the specified filters.');
                $this->showTroubleshootingTips();
                return;
            }

            if (EdgeTts::isUsingFallbackVoices()) {
                $this->warn('⚠️  Note: Using cached/fallback voices. API request failed.');
                $this->line('   The following voices are from the built-in database.');
                $this->line('   For the latest voices, please check your network connection or update the package.');
                $this->line('');
            }

            $this->table(
                ['Short Name', 'Name', 'Gender', 'Locale', 'Voice Type'],
                array_map(function ($voice) {
                    return [
                        $voice->shortName,
                        $voice->name,
                        $voice->gender,
                        $voice->locale,
                        $voice->voiceType,
                    ];
                }, $voices)
            );

            $this->line('');
            $this->info('Total voices: ' . count($voices));
            $this->comment('Use the "Short Name" value with --voice option in edge-tts:synthesize command');
            
            if (EdgeTts::isUsingFallbackVoices()) {
                $this->showTroubleshootingTips();
            }
        } catch (\Exception $e) {
            $this->error('Error fetching voices: ' . $e->getMessage());
            $this->showTroubleshootingTips();
            $this->line('');
            $this->info('Available fallback voices (built-in):');
            $this->listFallbackVoices();
        }
    }

    private function getVoices(): array
    {
        $locale = $this->option('locale');
        $gender = $this->option('gender');

        if ($locale) {
            return EdgeTts::voicesByLocale($locale);
        }

        if ($gender) {
            return EdgeTts::voicesByGender($gender);
        }

        return EdgeTts::voices();
    }

    private function showTroubleshootingTips(): void
    {
        $this->line('');
        $this->warn('📋 Troubleshooting Tips:');
        $this->line('');
        $this->line('   1. Check your internet connection');
        $this->line('   2. The Microsoft Edge TTS API may require authentication');
        $this->line('   3. The API endpoint may have changed');
        $this->line('   4. You may be rate-limited (HTTP 429)');
        $this->line('');
        $this->comment('   You can still use the built-in fallback voices for text-to-speech synthesis.');
        $this->comment('   Common voice names:');
        $this->line('      - zh-CN-XiaoxiaoNeural (Chinese, Female)');
        $this->line('      - zh-CN-YunxiNeural (Chinese, Male)');
        $this->line('      - en-US-JennyNeural (English, Female)');
        $this->line('      - en-US-GuyNeural (English, Male)');
        $this->line('');
        $this->comment('   Example usage:');
        $this->line('      vendor/bin/testbench edge-tts:synthesize "你好" --voice=zh-CN-XiaoxiaoNeural');
    }

    private function listFallbackVoices(): void
    {
        $fallbackVoices = [
            ['zh-CN-XiaoxiaoNeural', 'Chinese (Mandarin)', 'Female'],
            ['zh-CN-YunxiNeural', 'Chinese (Mandarin)', 'Male'],
            ['zh-CN-XiaoyiNeural', 'Chinese (Mandarin)', 'Female'],
            ['en-US-JennyNeural', 'English (US)', 'Female'],
            ['en-US-GuyNeural', 'English (US)', 'Male'],
            ['en-GB-MiaNeural', 'English (UK)', 'Female'],
            ['ja-JP-NanamiNeural', 'Japanese', 'Female'],
            ['ko-KR-SunHiNeural', 'Korean', 'Female'],
        ];

        $this->table(
            ['Short Name', 'Language', 'Gender'],
            $fallbackVoices
        );
    }
}
