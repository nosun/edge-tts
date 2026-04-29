<?php

namespace Nosun\EdgeTts\Services;

class DRM
{
    private const TRUSTED_CLIENT_TOKEN = '6A5AA1D4EAFF4E9FB37E23D68491D6F';
    private const WINDOWS_EPOCH = 11644473600;
    private const TOKEN_VALIDITY_SECONDS = 300;
    private const S_TO_NS = 10000000;

    public static function generateSecMsGec(): string
    {
        $ticks = self::getUnixTimestamp();
        $ticks += self::WINDOWS_EPOCH;
        $ticks -= $ticks % self::TOKEN_VALIDITY_SECONDS;
        $ticks *= self::S_TO_NS / 100;
        
        $strToHash = sprintf('%.0f', $ticks) . self::TRUSTED_CLIENT_TOKEN;
        
        return strtoupper(hash('sha256', $strToHash));
    }

    public static function getUnixTimestamp(): int
    {
        return time();
    }
}
