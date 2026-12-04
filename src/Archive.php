<?php

declare(strict_types=1);


namespace Doom;

use Doom\Graphics\Flat;
use Doom\Graphics\Patch;
use Doom\Graphics\PatchTable;
use Doom\Graphics\Sprite;
use Doom\Graphics\TexturePatch;
use Doom\Graphics\TextureXList;
use Illuminate\Support\Collection;
use Shufflingpixels\IO\Buffer;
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
     * Reads an archive from a ReadSeekerInterface.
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

    /**
     * Reads lump data for a given entry and returns it as a scoped ReadSeekerInterface.
     */
    public function readEntry(ArchiveEntry $entry): ReadSeekerInterface
    {
        return new Buffer($this->readEntryString($entry));
    }

    /**
     * Parses the PNAMES lump into a PatchTable
     */
    public function patchTable(): PatchTable
    {
        $entry = $this->directory->byName('PNAMES');

        return $entry !== null
            ? PatchTable::read($this->readEntry($entry))
            : new PatchTable();
    }

    /**
     * Parses a TEXTURE1 or TEXTURE2 lump into a TextureXList, or null if the lump is absent.
     */
    public function textureList(int $index = 1): TextureXList
    {
        $entry = $this->directory->byName(sprintf('TEXTURE%d', $index));

        return $entry !== null
            ? TextureXList::read($this->readEntry($entry))
            : new TextureXList();
    }

    /**
     * Parses all TEXTUREX lumps between $start and $end into textureXList
     */
    public function textureLists(int $start = 1, int $end = 2) : TextureXList
    {
        $textures = new TextureXList();

        for ($i = $start; $i <= $end; $i++) {
            $textures = $textures->merge($this->textureList($i));
        }

        return $textures;
    }

    /**
     * Resolves and parses a patch lump by name.
     */
    public function patch(string $name): ?Patch
    {
        $entry = $this->directory->byName($name);

        if ($entry === null || $entry->size <= 0) {
            return null;
        }

        return Patch::read($this->readEntry($entry));
    }

    /**
     * Returns true when a renderable patch lump exists for the given name.
     */
    public function hasPatch(string $name): bool
    {
        return $this->patch($name) !== null;
    }

    /**
     * Resolves a texture patch placement to a Patch using PNAMES.
     */
    public function resolveTexturePatch(TexturePatch $texturePatch, ?PatchTable $patchTable = null): ?Patch
    {
        $table = $patchTable ?? $this->patchTable();
        $patchName = $texturePatch->patchName($table);

        return $patchName !== null
            ? $this->patch($patchName)
            : null;
    }

    /**
     * Returns true when the texture patch can be resolved to a renderable patch lump.
     */
    public function isTexturePatchResolved(TexturePatch $texturePatch, ?PatchTable $patchTable = null): bool
    {
        return $this->resolveTexturePatch($texturePatch, $patchTable) !== null;
    }

    /**
     * Returns sprite-named lumps found within the SPRITES namespace marker family.
     */
    public function sprites(): Collection
    {
        return $this->directory
            ->betweenNamespace(ArchiveNamespace::SPRITES)
            ->filter(static fn (ArchiveEntry $e) => $e->size > 0 && Sprite::isValidName($e->name))
            ->map(fn (ArchiveEntry $e) => Sprite::read(
                $e->name,
                $this->readEntry($e),
            ));
    }

    /**
     * Returns all flat lumps found within the FLAT namespace marker family.
     */
    public function flats(): Collection
    {
        return $this->directory
            ->betweenNamespace(ArchiveNamespace::FLAT)
            ->filter(static fn (ArchiveEntry $e) => $e->size > 0)
            ->map(fn (ArchiveEntry $e) => new Flat(
                name: $e->name,
                pixels: $this->readEntryString($e),
            ));
    }
}
