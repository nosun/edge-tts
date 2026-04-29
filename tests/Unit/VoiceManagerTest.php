<?php

namespace Nosun\EdgeTts\Tests\Unit;

use Nosun\EdgeTts\DTO\Voice;
use Nosun\EdgeTts\Services\VoiceManager;
use Nosun\EdgeTts\Tests\TestCase;

class VoiceManagerTest extends TestCase
{
    private array $mockVoiceData = [
        [
            'Name' => 'Microsoft Server Speech Text to Speech Voice (en-US, JennyNeural)',
            'ShortName' => 'en-US-JennyNeural',
            'Gender' => 'Female',
            'Locale' => 'en-US',
            'LocaleName' => 'English (United States)',
            'VoiceType' => 'Neural',
            'Status' => 'GA',
            'StyleList' => ['assistant', 'chat', 'customerservice'],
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
        ],
        [
            'Name' => 'Microsoft Server Speech Text to Speech Voice (zh-CN, XiaoxiaoNeural)',
            'ShortName' => 'zh-CN-XiaoxiaoNeural',
            'Gender' => 'Female',
            'Locale' => 'zh-CN',
            'LocaleName' => 'Chinese (Mandarin, Simplified)',
            'VoiceType' => 'Neural',
            'Status' => 'GA',
            'StyleList' => [],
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
        ],
    ];

    public function test_filters_voices_by_locale(): void
    {
        $manager = new VoiceManager($this->mockVoiceData);
        
        $enVoices = $manager->findByLocale('en-US');
        $zhVoices = $manager->findByLocale('zh-CN');

        $this->assertCount(2, $enVoices);
        $this->assertCount(2, $zhVoices);
        $this->assertEquals('en-US', $enVoices[0]->locale);
        $this->assertEquals('zh-CN', $zhVoices[0]->locale);
    }

    public function test_finds_voice_by_name(): void
    {
        $manager = new VoiceManager($this->mockVoiceData);
        
        $voice = $manager->findByName('en-US-JennyNeural');
        
        $this->assertNotNull($voice);
        $this->assertEquals('en-US-JennyNeural', $voice->shortName);
        $this->assertEquals('Female', $voice->gender);
    }

    public function test_returns_null_for_unknown_voice(): void
    {
        $manager = new VoiceManager($this->mockVoiceData);
        
        $voice = $manager->findByName('non-existent-voice');
        
        $this->assertNull($voice);
    }

    public function test_filters_voices_by_gender(): void
    {
        $manager = new VoiceManager($this->mockVoiceData);
        
        $femaleVoices = $manager->findByGender('Female');
        $maleVoices = $manager->findByGender('Male');

        $this->assertCount(2, $femaleVoices);
        $this->assertCount(2, $maleVoices);
        
        foreach ($femaleVoices as $voice) {
            $this->assertEquals('Female', $voice->gender);
        }
        
        foreach ($maleVoices as $voice) {
            $this->assertEquals('Male', $voice->gender);
        }
    }

    public function test_returns_empty_array_for_unknown_locale(): void
    {
        $manager = new VoiceManager($this->mockVoiceData);
        
        $voices = $manager->findByLocale('unknown-LOCALE');
        
        $this->assertEmpty($voices);
    }

    public function test_all_returns_all_voices(): void
    {
        $manager = new VoiceManager($this->mockVoiceData);
        
        $voices = $manager->all();
        
        $this->assertCount(4, $voices);
        $this->assertContainsOnlyInstancesOf(Voice::class, $voices);
    }

    public function test_voice_converts_to_array(): void
    {
        $manager = new VoiceManager($this->mockVoiceData);
        $voice = $manager->findByName('en-US-JennyNeural');
        
        $array = $voice->toArray();
        
        $this->assertIsArray($array);
        $this->assertArrayHasKey('name', $array);
        $this->assertArrayHasKey('short_name', $array);
        $this->assertArrayHasKey('gender', $array);
        $this->assertArrayHasKey('locale', $array);
    }
}
