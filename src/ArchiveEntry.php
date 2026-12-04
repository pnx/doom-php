<?php

declare(strict_types=1);


namespace Doom;

use Shufflingpixels\IO\BinaryReader;

/**
 * A single WAD lump directory entry, holding the lump's name, file offset, and byte size.
 */
class ArchiveEntry
{
    public function __construct(
        public readonly string $name,
        public readonly int $offset,
        public readonly int $size,
    ) {}

    /**
     * Reads a 16-byte directory entry (offset, size, name) from the reader.
     */
    public static function read(BinaryReader $reader): self
    {
        $offset = $reader->readInt32LE();
        $size = $reader->readInt32LE();
        $name = $reader->readPaddedString(8);

        return new self(name: $name, offset: $offset, size: $size);
    }

    public function isEmpty(): bool
    {
        return $this->size < 1;
    }

    /**
     * Marker lumps have zero size
     */
    public function isMarker() : bool
    {
        return $this->isEmpty();
    }
}
