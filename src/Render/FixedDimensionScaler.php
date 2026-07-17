<?php

declare(strict_types=1);

namespace Doom\Render;

use GdImage;
use InvalidArgumentException;
use RuntimeException;

final class FixedDimensionScaler
{
    /**
     * Resize to fixed dimensions when both targets are provided; otherwise keep source size.
     *
     * Width and height are required together to avoid ambiguous aspect-ratio behavior.
     */
    public static function scale(
        GdImage $image,
        ?int $targetWidth,
        ?int $targetHeight,
        string $targetName,
    ): GdImage {
        if ($targetWidth === null && $targetHeight === null) {
            return $image;
        }

        if ($targetWidth === null || $targetHeight === null) {
            throw new InvalidArgumentException("{$targetName} target width and height must both be provided.");
        }

        if ($targetWidth <= 0 || $targetHeight <= 0) {
            throw new InvalidArgumentException("{$targetName} target width and height must be greater than zero.");
        }

        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);

        if ($sourceWidth === $targetWidth && $sourceHeight === $targetHeight) {
            return $image;
        }

        $scaled = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($scaled === false) {
            throw new RuntimeException("Unable to create {$targetName} image at requested dimensions.");
        }

        // Preserve alpha so PNG/GIF renderers keep transparent pixels after scaling.
        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);

        $transparent = imagecolorallocatealpha($scaled, 0, 0, 0, 127);
        if ($transparent === false) {
            throw new RuntimeException("Unable to allocate transparent background for {$targetName} scaling.");
        }

        // Pre-fill avoids artifacts in partially transparent regions during resampling.
        if (imagefilledrectangle($scaled, 0, 0, $targetWidth - 1, $targetHeight - 1, $transparent) !== true) {
            throw new RuntimeException("Unable to clear {$targetName} target canvas before scaling.");
        }

        if (imagecopyresampled($scaled, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight) !== true) {
            throw new RuntimeException("Unable to resize {$targetName} image.");
        }

        return $scaled;
    }
}
