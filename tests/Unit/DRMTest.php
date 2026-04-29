<?php

namespace Nosun\EdgeTts\Tests\Unit;

use Nosun\EdgeTts\Exceptions\SkewAdjustmentException;
use Nosun\EdgeTts\Services\DRM;
use Nosun\EdgeTts\Tests\TestCase;

class DRMTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DRM::resetClockSkew();
    }
    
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

    public function test_get_unix_timestamp_returns_float(): void
    {
        $timestamp = DRM::getUnixTimestamp();
        
        $this->assertIsFloat($timestamp);
        $this->assertGreaterThan(0, $timestamp);
    }
    
    public function test_generate_muid_returns_valid_string(): void
    {
        $muid = DRM::generateMuid();
        
        $this->assertIsString($muid);
        $this->assertEquals(32, strlen($muid));
        $this->assertMatchesRegularExpression('/^[A-F0-9]+$/', $muid);
    }
    
    public function test_generate_muid_returns_unique_values(): void
    {
        $muid1 = DRM::generateMuid();
        $muid2 = DRM::generateMuid();
        
        $this->assertNotEquals($muid1, $muid2);
    }
    
    public function test_headers_with_muid_adds_cookie_header(): void
    {
        $headers = ['User-Agent' => 'Test/1.0'];
        $result = DRM::headersWithMuid($headers);
        
        $this->assertArrayHasKey('Cookie', $result);
        $this->assertStringStartsWith('muid=', $result['Cookie']);
        $this->assertStringEndsWith(';', $result['Cookie']);
    }
    
    public function test_clock_skew_initial_value_is_zero(): void
    {
        $this->assertEquals(0.0, DRM::getClockSkew());
    }
    
    public function test_adjust_clock_skew_adds_to_existing_skew(): void
    {
        DRM::adjustClockSkew(10.5);
        $this->assertEquals(10.5, DRM::getClockSkew());
        
        DRM::adjustClockSkew(5.5);
        $this->assertEquals(16.0, DRM::getClockSkew());
    }
    
    public function test_reset_clock_skew_resets_to_zero(): void
    {
        DRM::adjustClockSkew(100.0);
        $this->assertEquals(100.0, DRM::getClockSkew());
        
        DRM::resetClockSkew();
        $this->assertEquals(0.0, DRM::getClockSkew());
    }
    
    public function test_handle_client_response_error_parses_server_date(): void
    {
        $serverDate = 'Wed, 29 Apr 2026 12:00:00 GMT';
        
        DRM::handleClientResponseError($serverDate);
        
        $this->assertNotEquals(0.0, DRM::getClockSkew());
    }
    
    public function test_handle_client_response_error_throws_exception_for_empty_date(): void
    {
        $this->expectException(SkewAdjustmentException::class);
        $this->expectExceptionMessage('No server date in headers.');
        
        DRM::handleClientResponseError('');
    }
    
    public function test_handle_client_response_error_throws_exception_for_invalid_date(): void
    {
        $this->expectException(SkewAdjustmentException::class);
        $this->expectExceptionMessage('Failed to parse server date');
        
        DRM::handleClientResponseError('invalid-date-format');
    }
}
