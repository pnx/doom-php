<?php

declare(strict_types=1);


namespace Doom;

use Illuminate\Support\Collection;
use Shufflingpixels\IO\BinaryReader;

/**
 * The WAD lump directory — a typed Collection of ArchiveEntry instances.
 *
 * @extends Collection<int, ArchiveEntry>
 */
class Directory extends Collection
{
    /**
     * Find the first entry by name. Returns null if lump is missing.
     */
    public function byName(string $name) : ?ArchiveEntry
    {
        return $this->firstWhere('name', $name);
    }

    /**
     * Reads num_lumps directory entries from the reader's current position.
     */
    public static function read(BinaryReader $reader, int $num_lumps): self
    {
        return static::times($num_lumps,
            static fn () => ArchiveEntry::read($reader));
    }
}
