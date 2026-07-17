<?php

declare(strict_types=1);

namespace Doom\Render;

use Doom\Graphics\Patch;
use GdImage;
use InvalidArgumentException;
use RuntimeException;

use function ord, is_array, is_int, is_string, strlen;

final class PatchRasterizer
{
    /**
     * Draws a patch onto an existing image at a given origin, clipped to the destination bounds.
     *
     * @param array<int, array{0: int, 1: int, 2: int}> $palette
     */
    public static function drawPatch(
        GdImage $image,
        Patch $patch,
        int $originX,
        int $originY,
        int $clipWidth,
        int $clipHeight,
        array $palette,
        string $targetName,
    ): void {
        for ($column = 0; $column < $patch->width; $column++) {
            $x = $originX + $column;

            if ($x < 0 || $x >= $clipWidth) {
                continue;
            }

            $posts = $patch->columns->get($column, []);

            if (! is_array($posts)) {
                throw new InvalidArgumentException("Patch column {$column} must be an array of posts.");
            }

            foreach ($posts as $postIndex => $post) {
                if (! is_array($post)) {
                    throw new InvalidArgumentException("Patch post {$postIndex} in column {$column} must be an array.");
                }

                $topDelta = $post['top_delta'] ?? null;
                $pixels = $post['pixels'] ?? null;

                if (! is_int($topDelta) || ! is_string($pixels)) {
                    throw new InvalidArgumentException(
                        "Patch post {$postIndex} in column {$column} must contain int top_delta and string pixels.",
                    );
                }

                $length = strlen($pixels);

                for ($offset = 0; $offset < $length; $offset++) {
                    $y = $originY + $topDelta + $offset;

                    if ($y < 0 || $y >= $clipHeight) {
                        continue;
                    }

                    $paletteIndex = ord($pixels[$offset]);
                    [$red, $green, $blue] = $palette[$paletteIndex];
                    $color = ($red << 16) | ($green << 8) | $blue;

                    if (imagesetpixel($image, $x, $y, $color) !== true) {
                        throw new RuntimeException("Unable to set {$targetName} pixel at ({$x}, {$y}).");
                    }
                }
            }
        }
    }
}
