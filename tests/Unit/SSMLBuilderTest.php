<?php

namespace Nosun\EdgeTts\Tests\Unit;

use Nosun\EdgeTts\Services\SSMLBuilder;
use Nosun\EdgeTts\Tests\TestCase;

class SSMLBuilderTest extends TestCase
{
    public function test_builds_valid_ssml_with_default_options(): void
    {
        $builder = new SSMLBuilder();
        $ssml = $builder->text('Hello World')
            ->voice('en-US-JennyNeural')
            ->build();

        $this->assertStringContainsString('<speak', $ssml);
        $this->assertStringContainsString('Hello World', $ssml);
        $this->assertStringContainsString('en-US-JennyNeural', $ssml);
        $this->assertStringContainsString('<prosody', $ssml);
    }

    public function test_applies_rate_to_ssml(): void
    {
        $builder = new SSMLBuilder();
        $ssml = $builder->text('Hello')
            ->voice('en-US-JennyNeural')
            ->rate('+50%')
            ->build();

        $this->assertStringContainsString('rate="+50%"', $ssml);
    }

    public function test_applies_pitch_to_ssml(): void
    {
        $builder = new SSMLBuilder();
        $ssml = $builder->text('Hello')
            ->voice('en-US-JennyNeural')
            ->pitch('+10Hz')
            ->build();

        $this->assertStringContainsString('pitch="+10Hz"', $ssml);
    }

    public function test_applies_volume_to_ssml(): void
    {
        $builder = new SSMLBuilder();
        $ssml = $builder->text('Hello')
            ->voice('en-US-JennyNeural')
            ->volume('+50%')
            ->build();

        $this->assertStringContainsString('volume="+50%"', $ssml);
    }

    public function test_escapes_xml_special_characters(): void
    {
        $builder = new SSMLBuilder();
        $ssml = $builder->text('Hello & welcome <to> "world"')
            ->voice('en-US-JennyNeural')
            ->build();

        $this->assertStringContainsString('&amp;', $ssml);
        $this->assertStringContainsString('&lt;', $ssml);
        $this->assertStringContainsString('&gt;', $ssml);
        $this->assertStringContainsString('&quot;', $ssml);
    }

    public function test_fluent_interface(): void
    {
        $builder = new SSMLBuilder();
        $result = $builder->text('Hello')
            ->voice('en-US-JennyNeural')
            ->rate('+0%')
            ->pitch('+0Hz')
            ->volume('+0%');

        $this->assertInstanceOf(SSMLBuilder::class, $result);
    }

    public function test_handles_multibyte_characters(): void
    {
        $builder = new SSMLBuilder();
        $chineseText = '你好世界';
        $ssml = $builder->text($chineseText)
            ->voice('zh-CN-XiaoxiaoNeural')
            ->build();

        $this->assertStringContainsString($chineseText, $ssml);
    }

    public function test_infers_locale_from_voice_name(): void
    {
        $builder = new SSMLBuilder();
        
        $ssml1 = $builder->text('Hello')
            ->voice('en-US-JennyNeural')
            ->build();
        $this->assertStringContainsString('xml:lang="en-US"', $ssml1);

        $ssml2 = $builder->text('你好')
            ->voice('zh-CN-XiaoxiaoNeural')
            ->build();
        $this->assertStringContainsString('xml:lang="zh-CN"', $ssml2);
    }
}
