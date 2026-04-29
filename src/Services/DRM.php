<?php

namespace Nosun\EdgeTts\Services;

use Nosun\EdgeTts\Exceptions\SkewAdjustmentException;

class DRM
{
    private const TRUSTED_CLIENT_TOKEN = '6A5AA1D4EAFF4E9FB37E23D68491D6F4';
    private const WINDOWS_EPOCH = 11644473600;
    private const TOKEN_VALIDITY_SECONDS = 300;
    private const S_TO_NS = 1000000000;  // 1e9 纳秒/秒
    private const HUNDRED_NANOSECONDS_PER_SECOND = 10000000;  // 1e7 个 100 纳秒间隔/秒
    
    private static float $clockSkew = 0.0;

    public static function generateSecMsGec(): string
    {
        $ticks = self::getUnixTimestamp();
        $ticks += self::WINDOWS_EPOCH;
        $ticks -= $ticks % self::TOKEN_VALIDITY_SECONDS;
        // 转换为 Windows 文件时间格式（100 纳秒间隔）
        $ticks *= self::HUNDRED_NANOSECONDS_PER_SECOND;
        
        $strToHash = sprintf('%.0f', $ticks) . self::TRUSTED_CLIENT_TOKEN;
        
        return strtoupper(hash('sha256', $strToHash));
    }

    public static function getUnixTimestamp(): float
    {
        return time() + self::$clockSkew;
    }
    
    public static function adjustClockSkew(float $skewSeconds): void
    {
        self::$clockSkew += $skewSeconds;
    }
    
    public static function handleClientResponseError(string $serverDate): void
    {
        if (empty($serverDate)) {
            throw SkewAdjustmentException::create("No server date in headers.");
        }
        
        $serverDateParsed = \DateTime::createFromFormat('D, d M Y H:i:s T', $serverDate);
        if ($serverDateParsed === false) {
            // 尝试其他格式
            $serverDateParsed = \DateTime::createFromFormat('D, d-M-Y H:i:s T', $serverDate);
            if ($serverDateParsed === false) {
                throw SkewAdjustmentException::create("Failed to parse server date: {$serverDate}");
            }
        }
        
        $serverTimestamp = $serverDateParsed->getTimestamp();
        $clientTimestamp = self::getUnixTimestamp();
        
        self::adjustClockSkew($serverTimestamp - $clientTimestamp);
    }
    
    public static function generateMuid(): string
    {
        return strtoupper(bin2hex(random_bytes(16)));
    }
    
    public static function headersWithMuid(array $headers): array
    {
        $combinedHeaders = $headers;
        $combinedHeaders['Cookie'] = 'muid=' . self::generateMuid() . ';';
        return $combinedHeaders;
    }
    
    public static function resetClockSkew(): void
    {
        self::$clockSkew = 0.0;
    }
    
    public static function getClockSkew(): float
    {
        return self::$clockSkew;
    }
}
