<?php

namespace Nosun\EdgeTts\Services;

class TextProcessor
{
    public static function removeIncompatibleCharacters(string $text): string
    {
        $result = '';
        $length = mb_strlen($text, 'UTF-8');
        
        for ($i = 0; $i < $length; $i++) {
            $char = mb_substr($text, $i, 1, 'UTF-8');
            $code = mb_ord($char, 'UTF-8');
            
            // 移除不支持的控制字符
            if ((0 <= $code && $code <= 8) || (11 <= $code && $code <= 12) || (14 <= $code && $code <= 31)) {
                $result .= ' ';
            } else {
                $result .= $char;
            }
        }
        
        return $result;
    }
    
    public static function splitTextByByteLength(string $text, int $byteLength): \Generator
    {
        // 确保文本是 UTF-8 编码
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', mb_detect_encoding($text));
        }
        
        while (strlen($text) > $byteLength) {
            // 找初始分割点
            $splitAt = self::findLastNewlineOrSpaceWithinLimit($text, $byteLength);
            
            if ($splitAt < 0) {
                // 没有找到换行或空格，找安全的 UTF-8 分割点
                $splitAt = self::findSafeUtf8SplitPoint($text);
            }
            
            // 调整分割点，避免切割 XML 实体
            $splitAt = self::adjustSplitPointForXmlEntity($text, $splitAt);
            
            if ($splitAt < 0) {
                throw new \InvalidArgumentException(
                    "Maximum byte length is too small or invalid text structure near '&' or invalid UTF-8"
                );
            }
            
            // 生成块
            $chunk = trim(substr($text, 0, $splitAt));
            if ($chunk) {
                yield $chunk;
            }
            
            // 准备下一次迭代
            $text = substr($text, $splitAt > 0 ? $splitAt : 1);
        }
        
        // 生成剩余部分
        $remainingChunk = trim($text);
        if ($remainingChunk) {
            yield $remainingChunk;
        }
    }
    
    private static function findLastNewlineOrSpaceWithinLimit(string $text, int $limit): int
    {
        // 优先找换行符
        $splitAt = strrpos(substr($text, 0, $limit), "\n");
        if ($splitAt === false) {
            // 没有换行符，找空格
            $splitAt = strrpos(substr($text, 0, $limit), " ");
        }
        return $splitAt === false ? -1 : $splitAt;
    }
    
    private static function findSafeUtf8SplitPoint(string $textSegment): int
    {
        $splitAt = strlen($textSegment);
        while ($splitAt > 0) {
            $substring = substr($textSegment, 0, $splitAt);
            if (mb_check_encoding($substring, 'UTF-8')) {
                return $splitAt;
            }
            $splitAt--;
        }
        return $splitAt;
    }
    
    private static function adjustSplitPointForXmlEntity(string $text, int $splitAt): int
    {
        while ($splitAt > 0 && strpos(substr($text, 0, $splitAt), "&") !== false) {
            $ampersandIndex = strrpos(substr($text, 0, $splitAt), "&");
            // 检查分号是否存在于 & 和分割点之间
            $substring = substr($text, $ampersandIndex, $splitAt - $ampersandIndex);
            if (strpos($substring, ";") !== false) {
                // 找到了终止的实体，安全使用原始分割点
                break;
            }
            // 分号不存在，移动分割点到 &
            $splitAt = $ampersandIndex;
        }
        return $splitAt;
    }
}
