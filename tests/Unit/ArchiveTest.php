<?php

use Doom\Archive;
use Doom\ArchiveEntry;
use Doom\Directory;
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
        expect($archive->readEntry($entry))->toBeString()->toHaveLength($entry->size);
    });
});
