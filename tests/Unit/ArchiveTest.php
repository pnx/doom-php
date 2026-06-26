<?php

use Doom\Archive;
use Doom\ArchiveEntry;
use Doom\Directory;
use Doom\Graphics\PatchTable;
use Doom\Graphics\TextureXList;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../data/test.wad';

describe('Archive', function () use ($wad_path) {
    it('opens a WAD file and populates a directory', function () use ($wad_path) {
        $archive = Archive::open(File::open($wad_path, FileMode::READ));

        expect($archive->directory)->toBeInstanceOf(Directory::class);
        expect($archive->directory)->toHaveCount($archive->header->num_lumps);
        expect($archive->directory->first())->toBeInstanceOf(ArchiveEntry::class);
    });

    it('reads lump data for a non-empty entry', function () use ($wad_path) {
        $archive = Archive::open(File::open($wad_path, FileMode::READ));

        $entry = $archive->directory->first(fn (ArchiveEntry $e) => $e->size > 0);

        expect($entry)->not->toBeNull();
        expect($archive->readEntryString($entry))->toBeString()->toHaveLength($entry->size);
    });

    it('returns a PatchTable when PNAMES lump exists', function () use ($wad_path) {
        $archive = Archive::open(File::open($wad_path, FileMode::READ));

        expect($archive->patchTable())->toBeInstanceOf(PatchTable::class)->not->toBeEmpty();
    });

    it('returns null from patchTable() when PNAMES is absent', function () {
        $reader = \Shufflingpixels\IO\BinaryReader::string("IWAD\x00\x00\x00\x00\x0c\x00\x00\x00");
        $archive = Archive::read($reader);

        expect($archive->patchTable())->toBeNull();
    });

    it('returns a TextureXList when TEXTURE1 lump exists', function () use ($wad_path) {
        $archive = Archive::open(File::open($wad_path, FileMode::READ));

        expect($archive->textureList())->toBeInstanceOf(TextureXList::class)->not->toBeEmpty();
    });

    it('returns null from textureList() when the lump is absent', function () {
        $reader = \Shufflingpixels\IO\BinaryReader::string("IWAD\x00\x00\x00\x00\x0c\x00\x00\x00");
        $archive = Archive::read($reader);

        expect($archive->textureList())->toBeNull();
    });
});
