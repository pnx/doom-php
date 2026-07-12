<?php

declare(strict_types=1);

namespace Doom\Render;

use Doom\Graphics\DoomPalette;
use Doom\Graphics\Patch;
use GdImage;
use InvalidArgumentException;
use RuntimeException;

class PatchRenderer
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
     * Renders a patch to PNG bytes with transparent background.
     */
    public function toPng(Patch $patch, int $compression = -1): string
    {
        if ($compression < -1 || $compression > 9) {
            throw new InvalidArgumentException('PNG compression must be between -1 and 9.');
        }

        return $this->encode(
            patch: $patch,
            format: 'PNG',
            background: null,
            encoder: static fn (GdImage $image): bool => imagepng($image, null, $compression),
        );
    }

    /**
     * Renders a patch to JPEG bytes with a solid RGB background.
     *
     * @param array{0: int, 1: int, 2: int} $background
     */
    public function toJpeg(Patch $patch, int $quality = 90, array $background = [0, 0, 0]): string
    {
        if ($quality < 0 || $quality > 100) {
            throw new InvalidArgumentException('JPEG quality must be between 0 and 100.');
        }

        return $this->encode(
            patch: $patch,
            format: 'JPEG',
            background: self::normalizeBackground($background),
            encoder: static fn (GdImage $image): bool => imagejpeg($image, null, $quality),
        );
    }

    /**
     * @param array{0: int, 1: int, 2: int}|null $background
     * @param callable(GdImage): bool $encoder
     */
    private function encode(Patch $patch, string $format, ?array $background, callable $encoder): string
    {
        self::assertGdAvailable();

        $image = $this->renderImage($patch, $background);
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
            throw new RuntimeException("Failed to encode patch to {$format}.");
        }

        return $bytes;
    }

    /**
     * @param array{0: int, 1: int, 2: int}|null $background
     */
    private function renderImage(Patch $patch, ?array $background): GdImage
    {
        self::assertPatchDimensions($patch);

        $image = imagecreatetruecolor($patch->width, $patch->height);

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

            if (imagefilledrectangle($image, 0, 0, $patch->width - 1, $patch->height - 1, $transparent) !== true) {
                throw new RuntimeException('Unable to fill transparent patch background.');
            }
        } else {
            $fillColor = self::toColorInt($background[0], $background[1], $background[2]);

            if (imagefilledrectangle($image, 0, 0, $patch->width - 1, $patch->height - 1, $fillColor) !== true) {
                throw new RuntimeException('Unable to fill JPEG patch background.');
            }
        }

        $this->drawPosts($patch, $image);

        return $image;
    }

    private function drawPosts(Patch $patch, GdImage $image): void
    {
        for ($x = 0; $x < $patch->width; $x++) {
            $posts = $patch->columns->get($x, []);

            if (! is_array($posts)) {
                throw new InvalidArgumentException("Patch column {$x} must be an array of posts.");
            }

            foreach ($posts as $postIndex => $post) {
                if (! is_array($post)) {
                    throw new InvalidArgumentException("Patch post {$postIndex} in column {$x} must be an array.");
                }

                $topDelta = $post['top_delta'] ?? null;
                $pixels = $post['pixels'] ?? null;

                if (! is_int($topDelta) || ! is_string($pixels)) {
                    throw new InvalidArgumentException(
                        "Patch post {$postIndex} in column {$x} must contain int top_delta and string pixels.",
                    );
                }

                $length = strlen($pixels);

                for ($offset = 0; $offset < $length; $offset++) {
                    $y = $topDelta + $offset;

                    if ($y < 0 || $y >= $patch->height) {
                        continue;
                    }

                    $paletteIndex = ord($pixels[$offset]);
                    [$r, $g, $b] = $this->palette[$paletteIndex];
                    $color = self::toColorInt($r, $g, $b);

                    if (imagesetpixel($image, $x, $y, $color) !== true) {
                        throw new RuntimeException("Unable to set patch pixel at ({$x}, {$y}).");
                    }
                }
            }
        }
    }

    private static function assertPatchDimensions(Patch $patch): void
    {
        if ($patch->width <= 0 || $patch->height <= 0) {
            throw new InvalidArgumentException('Patch width and height must be greater than zero.');
        }
    }

    private static function assertGdAvailable(): void
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('GD extension is required to render patches.');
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
