<?php

declare(strict_types=1);

namespace Doom\Render;

use GdImage;
use InvalidArgumentException;
use RuntimeException;
use function strlen, ord, chr;

final class AnimatedGifBuilder
{
    /**
     * @param GdImage[] $frames
     */
    public static function fromFrames(array $frames, int $delayCentiseconds = 50, int $loopCount = 0): string
    {
        if ($frames === []) {
            throw new InvalidArgumentException('Animated GIF requires at least one frame.');
        }

        if ($delayCentiseconds < 0 || $delayCentiseconds > 65_535) {
            throw new InvalidArgumentException('GIF delay must be between 0 and 65535 centiseconds.');
        }

        if ($loopCount < 0 || $loopCount > 65_535) {
            throw new InvalidArgumentException('GIF loop count must be between 0 and 65535.');
        }

        $encodedFrames = array_map(self::encodeFrame(...), $frames);
        $parsedFrames = array_map(self::parseFrame(...), $encodedFrames);

        $output = 'GIF89a' . self::logicalScreenDescriptorWithoutGlobalColorTable($parsedFrames[0]['logical_screen_descriptor']);
        $output .= self::netscapeExtension($loopCount);

        foreach ($parsedFrames as $parsedFrame) {
            $output .= self::graphicsControlExtension($delayCentiseconds);
            $output .= self::imageBlockWithLocalColorTable($parsedFrame);
        }

        return $output . "\x3B";
    }

    private static function encodeFrame(GdImage $frame): string
    {
        if (ob_start() === false) {
            throw new RuntimeException('Unable to start output buffer for GIF frame encoding.');
        }

        $encoded = imagegif($frame, null);
        $bytes = ob_get_clean();

        if ($encoded !== true || ! is_string($bytes)) {
            throw new RuntimeException('Failed to encode GIF frame.');
        }

        return $bytes;
    }

    /**
     * @return array{
     *   logical_screen_descriptor:string,
     *   global_color_table:string,
     *   global_color_table_size_code:int,
     *   image_descriptor:string,
     *   local_color_table:string,
     *   local_color_table_size_code:int,
     *   image_data:string
     * }
     */
    private static function parseFrame(string $gif): array
    {
        $signature = substr($gif, 0, 6);

        if ($signature !== 'GIF87a' && $signature !== 'GIF89a') {
            throw new InvalidArgumentException('Frame is not a valid GIF stream.');
        }

        $length = strlen($gif);

        if ($length < 13) {
            throw new InvalidArgumentException('GIF frame is truncated before logical screen descriptor.');
        }

        $logicalScreenDescriptor = substr($gif, 6, 7);
        $packedField = ord($logicalScreenDescriptor[4]);
        $hasGlobalColorTable = ($packedField & 0x80) !== 0;
        $globalColorTableSizeCode = $packedField & 0x07;
        $globalColorTableSize = $hasGlobalColorTable ? 3 * (1 << ($globalColorTableSizeCode + 1)) : 0;
        $offset = 13;

        if ($length < $offset + $globalColorTableSize) {
            throw new InvalidArgumentException('GIF frame is truncated before global color table is complete.');
        }

        $globalColorTable = $hasGlobalColorTable ? substr($gif, $offset, $globalColorTableSize) : '';
        $offset += $globalColorTableSize;

        while ($offset < $length && ord($gif[$offset]) !== 0x2C) {
            $blockType = ord($gif[$offset]);

            if ($blockType === 0x21) {
                $offset += 2;
                $offset = self::skipSubBlocks($gif, $offset);
                continue;
            }

            if ($blockType === 0x3B) {
                throw new InvalidArgumentException('GIF frame does not contain an image descriptor block.');
            }

            throw new InvalidArgumentException('GIF frame contains an unknown block type before image descriptor.');
        }

        if ($offset + 10 > $length) {
            throw new InvalidArgumentException('GIF frame is truncated before image descriptor.');
        }

        $imageDescriptor = substr($gif, $offset, 10);
        $offset += 10;

        $imagePacked = ord($imageDescriptor[9]);
        $hasLocalColorTable = ($imagePacked & 0x80) !== 0;
        $localColorTableSizeCode = $imagePacked & 0x07;
        $localColorTableSize = $hasLocalColorTable ? 3 * (1 << ($localColorTableSizeCode + 1)) : 0;

        if ($length < $offset + $localColorTableSize) {
            throw new InvalidArgumentException('GIF frame is truncated before local color table is complete.');
        }

        $localColorTable = $hasLocalColorTable ? substr($gif, $offset, $localColorTableSize) : '';
        $offset += $localColorTableSize;

        if ($offset >= $length) {
            throw new InvalidArgumentException('GIF frame is truncated before image data.');
        }

        $lzwMinimumCodeSize = $gif[$offset];
        $offset += 1;
        $dataStart = $offset;
        $offset = self::skipSubBlocks($gif, $offset);
        $imageData = $lzwMinimumCodeSize . substr($gif, $dataStart, $offset - $dataStart);

        return [
            'logical_screen_descriptor' => $logicalScreenDescriptor,
            'global_color_table' => $globalColorTable,
            'global_color_table_size_code' => $globalColorTableSizeCode,
            'image_descriptor' => $imageDescriptor,
            'local_color_table' => $localColorTable,
            'local_color_table_size_code' => $localColorTableSizeCode,
            'image_data' => $imageData,
        ];
    }

    private static function logicalScreenDescriptorWithoutGlobalColorTable(string $logicalScreenDescriptor): string
    {
        if (strlen($logicalScreenDescriptor) !== 7) {
            throw new InvalidArgumentException('Logical screen descriptor must be exactly 7 bytes.');
        }

        $result = $logicalScreenDescriptor;
        $result[4] = chr(ord($result[4]) & 0x78);
        $result[5] = "\x00";

        return $result;
    }

    /**
     * @param array{
     *   global_color_table:string,
     *   global_color_table_size_code:int,
     *   image_descriptor:string,
     *   local_color_table:string,
     *   local_color_table_size_code:int,
     *   image_data:string
     * } $frame
     */
    private static function imageBlockWithLocalColorTable(array $frame): string
    {
        $colorTable = $frame['local_color_table'] !== ''
            ? $frame['local_color_table']
            : $frame['global_color_table'];

        $colorTableSizeCode = $frame['local_color_table'] !== ''
            ? $frame['local_color_table_size_code']
            : $frame['global_color_table_size_code'];

        if ($colorTable === '') {
            throw new InvalidArgumentException('GIF frame has no available color table to build animation frame.');
        }

        $imageDescriptor = $frame['image_descriptor'];
        $imageDescriptor[9] = chr((ord($imageDescriptor[9]) & 0x78) | 0x80 | ($colorTableSizeCode & 0x07));

        return $imageDescriptor . $colorTable . $frame['image_data'];
    }

    private static function skipSubBlocks(string $gif, int $offset): int
    {
        $length = strlen($gif);

        while (true) {
            if ($offset >= $length) {
                throw new InvalidArgumentException('GIF data is truncated while reading sub-blocks.');
            }

            $blockSize = ord($gif[$offset]);
            $offset += 1;

            if ($blockSize === 0) {
                return $offset;
            }

            if ($offset + $blockSize > $length) {
                throw new InvalidArgumentException('GIF data is truncated inside a data sub-block.');
            }

            $offset += $blockSize;
        }
    }

    private static function graphicsControlExtension(int $delayCentiseconds): string
    {
        return "\x21\xF9\x04\x04" . pack('v', $delayCentiseconds) . "\x00\x00";
    }

    private static function netscapeExtension(int $loopCount): string
    {
        return "\x21\xFF\x0BNETSCAPE2.0\x03\x01" . pack('v', $loopCount) . "\x00";
    }
}
