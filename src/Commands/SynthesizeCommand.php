<?php

namespace Nosun\EdgeTts\Commands;

use Illuminate\Console\Command;
use Nosun\EdgeTts\Facades\EdgeTts;

class SynthesizeCommand extends Command
{
    protected $signature = 'edge-tts:synthesize 
                            {text : The text to convert to speech}
                            {--O|output= : Output file path}
                            {--voice= : Voice name (e.g., en-US-JennyNeural)}
                            {--rate= : Speaking rate (+/-X%)}
                            {--pitch= : Voice pitch (+/-XHz)}
                            {--volume= : Volume (+/-X%)}
                            {--storage : Save to Laravel storage instead of local file}';

    protected $description = 'Convert text to speech using Microsoft Edge TTS';

    public function handle(): void
    {
        $text = $this->argument('text');
        
        $options = [];
        
        if ($this->option('voice')) {
            $options['voice'] = $this->option('voice');
        }
        if ($this->option('rate')) {
            $options['rate'] = $this->option('rate');
        }
        if ($this->option('pitch')) {
            $options['pitch'] = $this->option('pitch');
        }
        if ($this->option('volume')) {
            $options['volume'] = $this->option('volume');
        }

        $this->info('Converting text to speech...');
        $this->line('Text: ' . $text);

        if (isset($options['voice'])) {
            $this->line('Voice: ' . $options['voice']);
        }

        try {
            if ($this->option('storage')) {
                $output = $this->option('output') ?? 'tts_' . time() . '.mp3';
                $path = EdgeTts::synthesizeToStorage($text, $output, $options);
                $this->info('✓ Audio saved to storage: ' . $path);
            } elseif ($this->option('output')) {
                $output = $this->option('output');
                $path = EdgeTts::synthesizeToFile($text, $output, $options);
                $this->info('✓ Audio saved to: ' . $path);
            } else {
                $result = EdgeTts::synthesize($text, $options);
                $this->info('✓ Audio generated successfully');
                $this->line('Format: ' . $result->format);
                $this->line('Size: ' . $result->getAudioLength() . ' bytes');
                $this->comment('Use --output to save to a file, or --storage to save to Laravel storage');
            }
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
        }
    }
}
