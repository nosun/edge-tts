<?php

namespace Nosun\EdgeTts\Tests\Unit;

use Nosun\EdgeTts\Services\DRM;
use Nosun\EdgeTts\Tests\TestCase;

class DRMTest extends TestCase
{
    public function test_generate_sec_ms_gec_returns_valid_hash(): void
    {
        $token = DRM::generateSecMsGec();
        
        $this->assertIsString($token);
        $this->assertEquals(64, strlen($token));
        $this->assertMatchesRegularExpression('/^[A-F0-9]+$/', $token);
    }

    public function test_token_is_uppercase_hex(): void
    {
        $token = DRM::generateSecMsGec();
        
        $this->assertEquals($token, strtoupper($token));
        $this->assertTrue(ctype_xdigit($token));
    }

    public function test_multiple_calls_return_same_token_within_time_window(): void
    {
        $token1 = DRM::generateSecMsGec();
        $token2 = DRM::generateSecMsGec();
        
        $this->assertEquals($token1, $token2);
    }

    public function test_get_unix_timestamp_returns_integer(): void
    {
        $timestamp = DRM::getUnixTimestamp();
        
        $this->assertIsInt($timestamp);
        $this->assertGreaterThan(0, $timestamp);
    }
}
