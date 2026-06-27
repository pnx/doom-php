<?php

declare(strict_types=1);

namespace Doom\Graphics;

use Illuminate\Support\Collection;
use Shufflingpixels\IO\BinaryReader;
use Shufflingpixels\IO\ReadSeekerInterface;

/**
 * The PNAMES lump — an ordered list of patch names that textures reference by index.
 *
 * @extends Collection<int, string>
 */
class PatchTable extends Collection
{
    /**
     * Reads a PNAMES lump: a count followed by that many 8-byte null-padded patch names.
     */
    public static function read(ReadSeekerInterface $reader): self
    {
        $br = new BinaryReader($reader);

        $count = $br->readInt32LE();
        $read_name = static fn () => $br->readPaddedString(8);

        return static::times($count, $read_name);
    }
}
