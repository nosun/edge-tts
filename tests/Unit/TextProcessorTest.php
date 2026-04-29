<?php

namespace Nosun\EdgeTts\Tests\Unit;

use Nosun\EdgeTts\Services\TextProcessor;
use Nosun\EdgeTts\Tests\TestCase;

class TextProcessorTest extends TestCase
{
    public function test_remove_incompatible_characters_replaces_control_chars(): void
    {
        $text = "Hello" . chr(0) . "World" . chr(11) . "!";
        $result = TextProcessor::removeIncompatibleCharacters($text);
        
        $this->assertStringNotContainsString(chr(0), $result);
        $this->assertStringNotContainsString(chr(11), $result);
        $this->assertEquals('Hello World !', $result);
    }
    
    public function test_remove_incompatible_characters_leaves_normal_text_unchanged(): void
    {
        $text = 'Hello, World! 你好，世界！';
        $result = TextProcessor::removeIncompatibleCharacters($text);
        
        $this->assertEquals($text, $result);
    }
    
    public function test_remove_incompatible_characters_removes_vertical_tab(): void
    {
        $text = "Line1" . chr(11) . "Line2";
        $result = TextProcessor::removeIncompatibleCharacters($text);
        
        $this->assertEquals('Line1 Line2', $result);
    }
    
    public function test_split_text_by_byte_length_splits_at_newline(): void
    {
        $text = "Line1\nLine2\nLine3\nLine4";
        $byteLength = 15;
        
        $chunks = iterator_to_array(TextProcessor::splitTextByByteLength($text, $byteLength));
        
        $this->assertGreaterThan(1, count($chunks));
        $this->assertStringContainsString('Line1', $chunks[0]);
    }
    
    public function test_split_text_by_byte_length_splits_at_space(): void
    {
        $text = 'This is a long sentence that needs to be split';
        $byteLength = 20;
        
        $chunks = iterator_to_array(TextProcessor::splitTextByByteLength($text, $byteLength));
        
        $this->assertGreaterThan(1, count($chunks));
        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual($byteLength, strlen($chunk));
        }
    }
    
    public function test_split_text_by_byte_length_preserves_utf8_characters(): void
    {
        $text = '这是一段中文文本，需要正确处理UTF-8字符';
        $byteLength = 20;
        
        $chunks = iterator_to_array(TextProcessor::splitTextByByteLength($text, $byteLength));
        
        foreach ($chunks as $chunk) {
            $this->assertTrue(mb_check_encoding($chunk, 'UTF-8'), "Invalid UTF-8 in chunk: {$chunk}");
        }
    }
    
    public function test_split_text_by_byte_length_does_not_split_xml_entities(): void
    {
        $text = 'This &amp; that &quot;test&quot;';
        $byteLength = 15;
        
        $chunks = iterator_to_array(TextProcessor::splitTextByByteLength($text, $byteLength));
        
        foreach ($chunks as $chunk) {
            $ampCount = substr_count($chunk, '&');
            $semicolonCount = substr_count($chunk, ';');
            $this->assertEquals($ampCount, $semicolonCount, "Unterminated XML entity in chunk: {$chunk}");
        }
    }
    
    public function test_split_text_by_byte_length_returns_single_chunk_for_short_text(): void
    {
        $text = 'Short text';
        $byteLength = 100;
        
        $chunks = iterator_to_array(TextProcessor::splitTextByByteLength($text, $byteLength));
        
        $this->assertCount(1, $chunks);
        $this->assertEquals($text, $chunks[0]);
    }
    
    public function test_split_text_by_byte_length_trims_chunks(): void
    {
        $text = "  Line1  \n  Line2  ";
        $byteLength = 15;
        
        $chunks = iterator_to_array(TextProcessor::splitTextByByteLength($text, $byteLength));
        
        foreach ($chunks as $chunk) {
            $this->assertEquals(trim($chunk), $chunk);
        }
    }
    
    public function test_split_text_by_byte_length_handles_multibyte_characters(): void
    {
        $text = '日本語テスト';
        $byteLength = 10;
        
        $chunks = iterator_to_array(TextProcessor::splitTextByByteLength($text, $byteLength));
        
        foreach ($chunks as $chunk) {
            $this->assertTrue(mb_check_encoding($chunk, 'UTF-8'));
        }
        
        $recombined = implode('', $chunks);
        $this->assertEquals($text, $recombined);
    }
}
