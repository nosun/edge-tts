<?php

namespace Nosun\EdgeTts\Commands;

use Illuminate\Console\Command;
use Nosun\EdgeTts\Facades\EdgeTts;

class ListVoicesCommand extends Command
{
    protected $signature = 'edge-tts:voices
                            {--locale= : Filter by locale (e.g., en-US, zh-CN)}
                            {--gender= : Filter by gender (Male, Female)}';

    protected $description = 'List available voices for Microsoft Edge TTS';

    public function handle(): void
    {
        $this->info('Fetching available voices...');

        try {
            $voices = $this->getVoices();

            if (empty($voices)) {
                $this->warn('No voices found with the specified filters.');
                return;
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
        } catch (\Exception $e) {
            $this->error('Error fetching voices: ' . $e->getMessage());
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
}
