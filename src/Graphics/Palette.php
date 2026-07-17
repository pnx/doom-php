<?php

declare(strict_types=1);

namespace Doom\Graphics;

use ArrayAccess;
use Illuminate\Contracts\Support\Arrayable;
use InvalidArgumentException;
use LogicException;
use function ord, strlen, is_array, is_int, count;

/**
 * An immutable 256-color RGB palette.
 *
 * @implements ArrayAccess<int, array{0:int,1:int,2:int}>
 */
final class Palette implements ArrayAccess, Arrayable
{
    public const int COLORS = 256;
    public const int BYTES_PER_COLOR = 3;
    public const int PALETTE_BYTES = self::COLORS * self::BYTES_PER_COLOR;

    /** @var array<int, array{0:int,1:int,2:int}> */
    private readonly array $colors;

    /**
     * @param array<int, array{0:int,1:int,2:int}> $colors
     */
    public function __construct(array $colors)
    {
        $this->colors = self::normalizeColors($colors);
    }

    /**
     * Load a palette from a byte stream.
     *
     * @param string $bytes must be exactly 768 bytes.
     */
    public static function fromBytes(string $bytes): self
    {
        if (strlen($bytes) !== self::PALETTE_BYTES) {
            throw new InvalidArgumentException('Palette bytes must contain exactly 768 bytes.');
        }

        $colors = [];

        for ($index = 0; $index < self::COLORS; $index++) {
            $offset = $index * self::BYTES_PER_COLOR;
            $colors[$index] = [
                ord($bytes[$offset]),
                ord($bytes[$offset + 1]),
                ord($bytes[$offset + 2]),
            ];
        }

        return new self($colors);
    }

    /**
     * Get the color at the specific index
     *
     * @return array{0:int,1:int,2:int}
     */
    public function colorAt(int $index): array
    {
        if ($index < 0 || $index >= self::COLORS) {
            throw new InvalidArgumentException("Palette color index {$index} is out of bounds.");
        }

        return $this->colors[$index];
    }

    /**
     * @return array<int, array{0:int,1:int,2:int}>
     */
    public function toArray(): array
    {
        return $this->colors;
    }

    public function offsetExists(mixed $offset): bool
    {
        return is_int($offset) && $offset >= 0 && $offset < self::COLORS;
    }

    public function offsetGet(mixed $offset): mixed
    {
        if (! is_int($offset)) {
            throw new InvalidArgumentException('Palette index must be an integer.');
        }

        return $this->colorAt($offset);
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new LogicException('Palette is immutable and does not support mutation.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new LogicException('Palette is immutable and does not support mutation.');
    }

    /**
     * @param array<int, array{0:int,1:int,2:int}> $colors
     * @return array<int, array{0:int,1:int,2:int}>
     * @throws InvalidArgumentException
     */
    private static function normalizeColors(array $colors): array
    {
        $normalized = array_values($colors);

        if (count($normalized) !== self::COLORS) {
            throw new InvalidArgumentException('Palette must contain exactly 256 colors.');
        }

        foreach ($normalized as $index => $rgb) {
            if (! is_array($rgb) || count($rgb) !== self::BYTES_PER_COLOR) {
                throw new InvalidArgumentException("Palette color at index {$index} must be an RGB triplet.");
            }

            $channels = array_values($rgb);
            $normalized[$index] = [
                self::normalizeChannel($channels[0], $index, 0),
                self::normalizeChannel($channels[1], $index, 1),
                self::normalizeChannel($channels[2], $index, 2),
            ];
        }

        return $normalized;
    }

    /**
     * @throws InvalidArgumentException
     */
    private static function normalizeChannel(mixed $channel, int $index, int $channelIndex): int
    {
        if (! is_int($channel) || $channel < 0 || $channel > 255) {
            throw new InvalidArgumentException(
                "Palette channel {$channelIndex} at color index {$index} must be an int between 0 and 255.",
            );
        }

        return $channel;
    }
}
