<?php

namespace Nosun\EdgeTts\Tests\Feature;

use Nosun\EdgeTts\DTO\Voice;
use Nosun\EdgeTts\DTO\SynthesisResult;
use Nosun\EdgeTts\Facades\EdgeTts;
use Nosun\EdgeTts\Tests\TestCase;

class CommandsTest extends TestCase
{
    private array $sampleVoices;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->sampleVoices = [
            Voice::fromArray([
                'Name' => 'Microsoft Server Speech Text to Speech Voice (zh-CN, XiaoxiaoNeural)',
                'ShortName' => 'zh-CN-XiaoxiaoNeural',
                'Gender' => 'Female',
                'Locale' => 'zh-CN',
                'LocaleName' => 'Chinese (Mandarin, Simplified)',
                'VoiceType' => 'Neural',
                'Status' => 'GA',
                'StyleList' => ['chat', 'newscast'],
                'SecondaryLocaleList' => [],
            ]),
            Voice::fromArray([
                'Name' => 'Microsoft Server Speech Text to Speech Voice (zh-CN, YunxiNeural)',
                'ShortName' => 'zh-CN-YunxiNeural',
                'Gender' => 'Male',
                'Locale' => 'zh-CN',
                'LocaleName' => 'Chinese (Mandarin, Simplified)',
                'VoiceType' => 'Neural',
                'Status' => 'GA',
                'StyleList' => [],
                'SecondaryLocaleList' => [],
            ]),
            Voice::fromArray([
                'Name' => 'Microsoft Server Speech Text to Speech Voice (en-US, JennyNeural)',
                'ShortName' => 'en-US-JennyNeural',
                'Gender' => 'Female',
                'Locale' => 'en-US',
                'LocaleName' => 'English (United States)',
                'VoiceType' => 'Neural',
                'Status' => 'GA',
                'StyleList' => [],
                'SecondaryLocaleList' => [],
            ]),
        ];
    }

    public function test_synthesize_command_basic(): void
    {
        $mockResult = SynthesisResult::fromAudioData(
            'fake_audio_data',
            'audio-24khz-96kbitrate-mono-mp3'
        );

        EdgeTts::shouldReceive('synthesize')
            ->once()
            ->with('Hello World', \Mockery::type('array'))
            ->andReturn($mockResult);

        $this->artisan('edge-tts:synthesize', ['text' => 'Hello World'])
            ->expectsOutput('Converting text to speech...')
            ->expectsOutput('Text: Hello World')
            ->expectsOutput('✓ Audio generated successfully')
            ->expectsOutput('Format: audio-24khz-96kbitrate-mono-mp3')
            ->expectsOutput('Size: 15 bytes')
            ->assertExitCode(0);
    }

    public function test_synthesize_command_with_voice_option(): void
    {
        $mockResult = SynthesisResult::fromAudioData(
            'fake_audio_data',
            'audio-24khz-96kbitrate-mono-mp3'
        );

        EdgeTts::shouldReceive('synthesize')
            ->once()
            ->with('你好', \Mockery::subset(['voice' => 'zh-CN-XiaoxiaoNeural']))
            ->andReturn($mockResult);

        $this->artisan('edge-tts:synthesize', [
            'text' => '你好',
            '--voice' => 'zh-CN-XiaoxiaoNeural',
        ])
            ->expectsOutput('Converting text to speech...')
            ->expectsOutput('Text: 你好')
            ->expectsOutput('Voice: zh-CN-XiaoxiaoNeural')
            ->expectsOutput('✓ Audio generated successfully')
            ->assertExitCode(0);
    }

    public function test_synthesize_command_with_rate_pitch_volume(): void
    {
        $mockResult = SynthesisResult::fromAudioData(
            'fake_audio_data',
            'audio-24khz-96kbitrate-mono-mp3'
        );

        EdgeTts::shouldReceive('synthesize')
            ->once()
            ->with('Hello', \Mockery::type('array'))
            ->andReturn($mockResult);

        $this->artisan('edge-tts:synthesize', [
            'text' => 'Hello',
            '--rate' => '+20%',
            '--pitch' => '+10Hz',
            '--volume' => '+50%',
        ])
            ->expectsOutput('✓ Audio generated successfully')
            ->assertExitCode(0);
    }

    public function test_synthesize_command_with_output_file(): void
    {
        $testPath = sys_get_temp_dir() . '/test_output.mp3';
        
        EdgeTts::shouldReceive('synthesizeToFile')
            ->once()
            ->with('Hello', $testPath, \Mockery::any())
            ->andReturn($testPath);

        $this->artisan('edge-tts:synthesize', [
            'text' => 'Hello',
            '--output' => $testPath,
        ])
            ->expectsOutput('✓ Audio saved to: ' . $testPath)
            ->assertExitCode(0);
    }

    public function test_list_voices_command_basic(): void
    {
        EdgeTts::shouldReceive('voices')
            ->once()
            ->andReturn($this->sampleVoices);

        $this->artisan('edge-tts:voices')
            ->expectsOutput('Fetching available voices...')
            ->expectsTable(
                ['Short Name', 'Name', 'Gender', 'Locale', 'Voice Type'],
                [
                    ['zh-CN-XiaoxiaoNeural', 'Microsoft Server Speech Text to Speech Voice (zh-CN, XiaoxiaoNeural)', 'Female', 'zh-CN', 'Neural'],
                    ['zh-CN-YunxiNeural', 'Microsoft Server Speech Text to Speech Voice (zh-CN, YunxiNeural)', 'Male', 'zh-CN', 'Neural'],
                    ['en-US-JennyNeural', 'Microsoft Server Speech Text to Speech Voice (en-US, JennyNeural)', 'Female', 'en-US', 'Neural'],
                ]
            )
            ->expectsOutput('Total voices: 3')
            ->assertExitCode(0);
    }

    public function test_list_voices_command_with_locale_filter(): void
    {
        $zhVoices = array_filter($this->sampleVoices, fn($v) => $v->locale === 'zh-CN');
        
        EdgeTts::shouldReceive('voicesByLocale')
            ->once()
            ->with('zh-CN')
            ->andReturn(array_values($zhVoices));

        $this->artisan('edge-tts:voices', ['--locale' => 'zh-CN'])
            ->expectsOutput('Fetching available voices...')
            ->expectsOutput('Total voices: 2')
            ->assertExitCode(0);
    }

    public function test_list_voices_command_with_gender_filter(): void
    {
        $femaleVoices = array_filter($this->sampleVoices, fn($v) => $v->gender === 'Female');
        
        EdgeTts::shouldReceive('voicesByGender')
            ->once()
            ->with('Female')
            ->andReturn(array_values($femaleVoices));

        $this->artisan('edge-tts:voices', ['--gender' => 'Female'])
            ->expectsOutput('Fetching available voices...')
            ->expectsOutput('Total voices: 2')
            ->assertExitCode(0);
    }

    public function test_list_voices_command_no_results(): void
    {
        EdgeTts::shouldReceive('voicesByLocale')
            ->once()
            ->with('unknown-XX')
            ->andReturn([]);

        $this->artisan('edge-tts:voices', ['--locale' => 'unknown-XX'])
            ->expectsOutput('Fetching available voices...')
            ->expectsOutput('No voices found with the specified filters.')
            ->assertExitCode(0);
    }

    public function test_synthesize_command_handles_exception(): void
    {
        EdgeTts::shouldReceive('synthesize')
            ->once()
            ->andThrow(new \Exception('Network error: Connection timed out'));

        $this->artisan('edge-tts:synthesize', ['text' => 'Hello'])
            ->expectsOutput('Error: Network error: Connection timed out')
            ->assertExitCode(0);
    }

    public function test_list_voices_command_handles_exception(): void
    {
        EdgeTts::shouldReceive('voices')
            ->once()
            ->andThrow(new \Exception('Failed to fetch voices'));

        $this->artisan('edge-tts:voices')
            ->expectsOutput('Error fetching voices: Failed to fetch voices')
            ->assertExitCode(0);
    }
}
