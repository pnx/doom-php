<?php

declare(strict_types=1);

namespace Doom\Render;

use Doom\Graphics\DoomPalette;
use Doom\Graphics\Patch;
use Doom\Graphics\Texture;
use Doom\Graphics\TexturePatch;
use GdImage;
use InvalidArgumentException;
use RuntimeException;
use function is_int, is_array, is_string, count, array_key_exists;

class TextureRenderer
{
    /** @var array<int, array{0: int, 1: int, 2: int}> */
    private readonly array $palette;

    /**
     * @param array<int, array{0: int, 1: int, 2: int}>|null $palette
     */
    public function __construct(?array $palette = null)
    {
        $this->palette = $palette === null
            ? DoomPalette::default()->toArray()
            : self::normalizePalette($palette);
    }

    /**
     * Renders a texture to PNG bytes with transparent background.
     *
     * @param array<int, Patch> $patchesByIndex
     */
    public function toPng(
        Texture $texture,
        array $patchesByIndex,
        int $compression = -1,
        ?int $targetWidth = null,
        ?int $targetHeight = null,
    ): string
    {
        if ($compression < -1 || $compression > 9) {
            throw new InvalidArgumentException('PNG compression must be between -1 and 9.');
        }

        return $this->encode(
            texture: $texture,
            patchesByIndex: $patchesByIndex,
            format: 'PNG',
            background: null,
            targetWidth: $targetWidth,
            targetHeight: $targetHeight,
            encoder: static fn (GdImage $image): bool => imagepng($image, null, $compression),
        );
    }

    /**
     * Renders a texture to JPEG bytes with a solid RGB background.
     *
     * @param array<int, Patch> $patchesByIndex
     * @param array{0: int, 1: int, 2: int} $background
     */
    public function toJpeg(
        Texture $texture,
        array $patchesByIndex,
        int $quality = 90,
        array $background = [0, 0, 0],
        ?int $targetWidth = null,
        ?int $targetHeight = null,
    ): string {
        if ($quality < 0 || $quality > 100) {
            throw new InvalidArgumentException('JPEG quality must be between 0 and 100.');
        }

        return $this->encode(
            texture: $texture,
            patchesByIndex: $patchesByIndex,
            format: 'JPEG',
            background: self::normalizeBackground($background),
            targetWidth: $targetWidth,
            targetHeight: $targetHeight,
            encoder: static fn (GdImage $image): bool => imagejpeg($image, null, $quality),
        );
    }

    /**
     * @param array<int, Patch> $patchesByIndex
     * @param array{0: int, 1: int, 2: int}|null $background
     * @param callable(GdImage): bool $encoder
     */
    private function encode(
        Texture $texture,
        array $patchesByIndex,
        string $format,
        ?array $background,
        ?int $targetWidth,
        ?int $targetHeight,
        callable $encoder,
    ): string {
        self::assertGdAvailable();

        $image = $this->renderImage($texture, $patchesByIndex, $background);
        $image = FixedDimensionScaler::scale($image, $targetWidth, $targetHeight, 'texture');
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
            throw new RuntimeException("Failed to encode texture to {$format}.");
        }

        return $bytes;
    }

    /**
     * @param array<int, Patch> $patchesByIndex
     * @param array{0: int, 1: int, 2: int}|null $background
     */
    private function renderImage(Texture $texture, array $patchesByIndex, ?array $background): GdImage
    {
        self::assertTextureDimensions($texture);

        $image = imagecreatetruecolor($texture->width, $texture->height);

        if ($image === false) {
            throw new RuntimeException('Unable to create GD image resource.');
        }

        if ($background === null) {
            imagealphablending($image, false);
            imagesavealpha($image, true);

            $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
            if ($transparent === false) {
                throw new RuntimeException('Unable to allocate transparent background color.');
            }

            if (imagefilledrectangle($image, 0, 0, $texture->width - 1, $texture->height - 1, $transparent) !== true) {
                throw new RuntimeException('Unable to fill transparent texture background.');
            }
        } else {
            $fillColor = self::toColorInt($background[0], $background[1], $background[2]);

            if (imagefilledrectangle($image, 0, 0, $texture->width - 1, $texture->height - 1, $fillColor) !== true) {
                throw new RuntimeException('Unable to fill JPEG texture background.');
            }
        }

        foreach ($texture->patches as $patchPlacement) {
            if (! $patchPlacement instanceof TexturePatch) {
                throw new InvalidArgumentException('Texture patches must contain only TexturePatch instances.');
            }

            if (! array_key_exists($patchPlacement->patch, $patchesByIndex)) {
                continue;
            }

            $patch = $patchesByIndex[$patchPlacement->patch];

            if (! $patch instanceof Patch) {
                throw new InvalidArgumentException(
                    "Texture patch resolver value at index {$patchPlacement->patch} must be a Patch instance.",
                );
            }

            PatchRasterizer::drawPatch(
                image: $image,
                patch: $patch,
                originX: $patchPlacement->origin_x,
                originY: $patchPlacement->origin_y,
                clipWidth: $texture->width,
                clipHeight: $texture->height,
                palette: $this->palette,
                targetName: 'texture',
            );
        }

        return $image;
    }

    private static function assertTextureDimensions(Texture $texture): void
    {
        if ($texture->width <= 0 || $texture->height <= 0) {
            throw new InvalidArgumentException('Texture width and height must be greater than zero.');
        }
    }

    private static function assertGdAvailable(): void
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('GD extension is required to render textures.');
        }
    }

    /**
     * @param array<int, mixed> $palette
     * @return array<int, array{0: int, 1: int, 2: int}>
     */
    private static function normalizePalette(array $palette): array
    {
        if (count($palette) !== 256) {
            throw new InvalidArgumentException('Palette must contain exactly 256 colors.');
        }

        $normalized = [];

        for ($index = 0; $index < 256; $index++) {
            if (! array_key_exists($index, $palette)) {
                throw new InvalidArgumentException('Palette must have contiguous indexes from 0 to 255.');
            }

            $normalized[$index] = self::normalizeColor($palette[$index], "palette color {$index}");
        }

        return $normalized;
    }

    /**
     * @param mixed $background
     * @return array{0: int, 1: int, 2: int}
     */
    private static function normalizeBackground(mixed $background): array
    {
        return self::normalizeColor($background, 'JPEG background');
    }

    /**
     * @param mixed $color
     * @return array{0: int, 1: int, 2: int}
     */
    private static function normalizeColor(mixed $color, string $name): array
    {
        if (! is_array($color) || count($color) !== 3) {
            throw new InvalidArgumentException("{$name} must be an RGB triplet.");
        }

        $channels = array_values($color);

        return [
            self::normalizeChannel($channels[0], $name, 0),
            self::normalizeChannel($channels[1], $name, 1),
            self::normalizeChannel($channels[2], $name, 2),
        ];
    }

    private static function normalizeChannel(mixed $channel, string $name, int $channelIndex): int
    {
        if (! is_int($channel) || $channel < 0 || $channel > 255) {
            throw new InvalidArgumentException(
                "{$name} channel {$channelIndex} must be an int between 0 and 255.",
            );
        }

        return $channel;
    }

    private static function toColorInt(int $red, int $green, int $blue): int
    {
        return ($red << 16) | ($green << 8) | $blue;
    }
}
