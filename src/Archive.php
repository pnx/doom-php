<?php

declare(strict_types=1);


namespace Doom;

use Doom\Graphics\Flat;
use Doom\Graphics\PatchTable;
use Doom\Graphics\Sprite;
use Doom\Graphics\TextureXList;
use Illuminate\Support\Collection;
use Shufflingpixels\IO\BinaryReader;
use Shufflingpixels\IO\Buffer;
use Shufflingpixels\IO\File;

use Shufflingpixels\IO\ReaderInterface;
use Shufflingpixels\IO\ReadSeekerInterface;
use function sprintf;

class Archive
{
    private function __construct(
        private readonly ReadSeekerInterface $reader,
        public readonly Header $header,
        public readonly Directory $directory
    ) {}

    /**
     * Open a archive from a file descriptor
     */
    public static function open(File $file): self
    {
        return self::read($file);
    }

    /**
     * Read a archive from a BinaryReader
     */
    public static function read(ReadSeekerInterface $reader): self
    {
        $header = Header::read($reader);
        $reader->seek($header->directory_offset);
        $directory = Directory::read($reader, $header->num_lumps);

        return new self($reader, $header, $directory);
    }

    /**
     * Reads and returns the raw lump data for a given entry.
     */
    public function readEntryString(ArchiveEntry $entry): string
    {
        $this->reader->seek($entry->offset);
        return $this->reader->read($entry->size);
    }

    public function readEntry(ArchiveEntry $entry): ReadSeekerInterface
    {
        return new Buffer($this->readEntryString($entry));
    }

    /**
     * Parses the PNAMES lump into a PatchTable, or null if the lump is absent.
     */
    public function patchTable(): ?PatchTable
    {
        $entry = $this->directory->byName('PNAMES');

        return $entry !== null
            ? PatchTable::read($this->readEntry($entry))
            : null;
    }

    /**
     * Parses a TEXTUREX lump into a TextureXList, or null if the lump is absent.
     */
    public function textureList(int $index = 1): ?TextureXList
    {
        $entry = $this->directory->byName(sprintf('TEXTURE%d', $index));

        return $entry !== null
            ? TextureXList::read($this->readEntry($entry))
            : null;
    }

    /**
     * Returns all sprite lumps found between S_START and S_END namespace markers.
     */
    public function sprites(): Collection
    {
        return $this->directory
            ->between('S_START', 'S_END')
            ->filter(fn (ArchiveEntry $e) => $e->size > 0)
            ->map(fn (ArchiveEntry $e) => Sprite::read(
                $e->name,
                $this->readEntry($e),
            ));
    }

    /**
     * Returns all flat lumps found between F_START and F_END namespace markers.
     */
    public function flats(): Collection
    {
        return $this->directory
            ->between('F_START', 'F_END')
            ->filter(fn (ArchiveEntry $e) => $e->size > 0)
            ->map(fn (ArchiveEntry $e) => new Flat(
                name: $e->name,
                pixels: $this->readEntryString($e),
            ));
    }
}
