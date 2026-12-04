<?php

declare(strict_types=1);

namespace Doom\Graphics;

use Shufflingpixels\IO\ReadSeekerInterface;

use function strlen, substr;

/**
 * A sprite lump — a patch-format image with a name that encodes frame and rotation metadata.
 */
class Sprite
{
    public static function isValidName(string $name): bool
    {
        return preg_match('/^.{4}[A-Z][0-8](?:[A-Z][0-8])?$/D', $name) === 1;
    }

    public function __construct(
        public readonly string  $name,            // raw lump name, e.g. 'TROOA2A8'
        public readonly string  $sprite,          // 4-char base name, e.g. 'TROO'
        public readonly string  $frame,           // frame letter A–Z
        public readonly int     $rotation,        // 0–8 (0 = no rotation)
        public readonly ?string $mirror_frame,    // null for 6-char lump names
        public readonly ?int    $mirror_rotation, // null for 6-char lump names
        public readonly Patch   $patch,
    ) {}

    /**
     * Reads a sprite lump and parses its name into frame and rotation components.
     */
    public static function read(string $name, ReadSeekerInterface $reader): self
    {
        if (!self::isValidName($name)) {
            throw new \InvalidArgumentException("Invalid sprite name: {$name}");
        }

        return new self(
            name:            $name,
            sprite:          substr($name, 0, 4),
            frame:           $name[4],
            rotation:        (int) $name[5],
            mirror_frame:    strlen($name) >= 8 ? $name[6] : null,
            mirror_rotation: strlen($name) >= 8 ? (int) $name[7] : null,
            patch:           Patch::read($reader),
        );
    }
}
