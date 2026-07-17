<?php

declare(strict_types=1);

namespace Doom\Render;

use Doom\Graphics\Flat;
use Doom\Graphics\DoomPalette;
use Doom\Graphics\Palette;
use GdImage;
use InvalidArgumentException;
use RuntimeException;
use function strlen, ord, is_string;

class FlatRenderer
{
    private const int WIDTH = 64;
    private const int HEIGHT = 64;
    private const PIXEL_COUNT = self::WIDTH * self::HEIGHT;

    private readonly Palette $palette;

    /**
     * @param array<int, array{0: int, 1: int, 2: int}>|null $palette
     */
    public function __construct(?array $palette = null)
    {
        $this->palette = $palette === null
            ? DoomPalette::default()
            : new Palette($palette);
    }

    /**
     * Renders a flat to PNG bytes.
     */
    public function toPng(
        Flat $flat,
        int $compression = -1,
        ?int $targetWidth = null,
        ?int $targetHeight = null,
    ): string
    {
        if ($compression < -1 || $compression > 9) {
            throw new InvalidArgumentException('PNG compression must be between -1 and 9.');
        }

        return $this->encode(
            flat: $flat,
            format: 'PNG',
            targetWidth: $targetWidth,
            targetHeight: $targetHeight,
            encoder: static fn (GdImage $image): bool => imagepng($image, null, $compression),
        );
    }

    /**
     * Renders a flat to JPEG bytes.
     */
    public function toJpeg(
        Flat $flat,
        int $quality = 90,
        ?int $targetWidth = null,
        ?int $targetHeight = null,
    ): string
    {
        if ($quality < 0 || $quality > 100) {
            throw new InvalidArgumentException('JPEG quality must be between 0 and 100.');
        }

        return $this->encode(
            flat: $flat,
            format: 'JPEG',
            targetWidth: $targetWidth,
            targetHeight: $targetHeight,
            encoder: static fn (GdImage $image): bool => imagejpeg($image, null, $quality),
        );
    }

    /**
     * @param callable(GdImage): bool $encoder
     */
    private function encode(
        Flat $flat,
        string $format,
        ?int $targetWidth,
        ?int $targetHeight,
        callable $encoder,
    ): string
    {
        self::assertGdAvailable();

        $image = $this->renderImage($flat);
        $image = FixedDimensionScaler::scale($image, $targetWidth, $targetHeight, 'flat');
        $bufferLevel = ob_get_level();

        try {
            if (ob_start() === false) {
                throw new RuntimeException("Unable to start output buffer for {$format} encoding.");
            }

            $encoded = $encoder($image);
            $bytes = ob_get_clean();
        } catch (\Throwable $e) {
            while (ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }

            throw $e;
        }

        if ($encoded !== true || ! is_string($bytes)) {
            throw new RuntimeException("Failed to encode flat to {$format}.");
        }

        return $bytes;
    }

    private function renderImage(Flat $flat): GdImage
    {
        self::assertFlatPixels($flat->pixels);

        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);

        if ($image === false) {
            throw new RuntimeException('Unable to create GD image resource.');
        }

        for ($y = 0; $y < self::HEIGHT; $y++) {
            for ($x = 0; $x < self::WIDTH; $x++) {
                $pixelIndex = ($y * self::WIDTH) + $x;
                $paletteIndex = ord($flat->pixels[$pixelIndex]);
                [$r, $g, $b] = $this->palette->colorAt($paletteIndex);
                $color = ($r << 16) | ($g << 8) | $b;

                if (imagesetpixel($image, $x, $y, $color) !== true) {
                    throw new RuntimeException("Unable to set pixel at ({$x}, {$y}).");
                }
            }
        }

        return $image;
    }

    private static function assertFlatPixels(string $pixels): void
    {
        if (strlen($pixels) !== self::PIXEL_COUNT) {
            throw new InvalidArgumentException('Flat pixels must contain exactly 4096 bytes.');
        }
    }

    private static function assertGdAvailable(): void
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('GD extension is required to render flats.');
        }
    }

}
