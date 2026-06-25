<?php

declare(strict_types=1);

namespace Doom\Graphics;

use Illuminate\Support\Collection;
use Shufflingpixels\IO\BinaryReader;

/**
 * The PNAMES lump — an ordered list of patch names that textures reference by index.
 *
 * @extends Collection<int, string>
 */
class PatchTable extends Collection
{
    /**
     * Reads a PNAMES lump from the reader's current position.
     */
    public static function read(BinaryReader $reader): self
    {
        $count = $reader->readInt32LE();
        $read_name = static fn () => rtrim($reader->read(8), "\x00");

        return static::times($count, $read_name);
    }
}
