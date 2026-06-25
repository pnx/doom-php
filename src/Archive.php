<?php

declare(strict_types=1);


namespace Doom;

use Doom\Graphics\PatchTable;
use Doom\Graphics\TextureXList;
use Shufflingpixels\IO\BinaryReader;
use Shufflingpixels\IO\File;

use function sprintf;

class Archive
{
    private function __construct(
        private readonly BinaryReader $reader,
        public readonly Header $header,
        public readonly Directory $directory
    ) {}

    /**
     * Open a archive from a file descriptor
     */
    public static function open(File $file): self
    {
        return self::read(new BinaryReader($file));
    }

    /**
     * Read a archive from a BinaryReader
     */
    public static function read(BinaryReader $reader): self
    {
        $header = Header::read($reader);
        $reader->seek($header->directory_offset);
        $directory = Directory::read($reader, $header->num_lumps);

        return new self($reader, $header, $directory);
    }

    /**
     * Reads and returns the raw lump data for a given entry.
     */
    public function readEntry(ArchiveEntry $entry): string
    {
        $this->reader->seek($entry->offset);

        return $this->reader->read($entry->size);
    }

    /**
     * Parses the PNAMES lump into a PatchTable.
     */
    public function patchTable(): PatchTable
    {
        $entry = $this->directory->byName('PNAMES');
        $this->reader->seek($entry->offset);

        return PatchTable::read($this->reader);
    }

    /**
     * Parses a TEXTUREX lump into a TextureXList.
     */
    public function textureList(int $index = 1): TextureXList
    {
        $name = sprintf("TEXTURE%d", $index);
        $entry = $this->directory->byName($name);
        $this->reader->seek($entry->offset);

        return TextureXList::read($this->reader);
    }
}
