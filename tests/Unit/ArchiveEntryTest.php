<?php

use Doom\Archive;
use Doom\ArchiveEntry;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../data/test.wad';

describe('ArchiveEntry', function () use ($wad_path) {
    it('has a name, offset and size', function () use ($wad_path) {
        $archive = Archive::open(File::open($wad_path, FileMode::READ));
        $entry = $archive->directory->first();

        expect($entry->name)->toBeString()
            ->and($entry->offset)->toBeInt()
            ->and($entry->size)->toBeInt();
    });

    it('trims null bytes from lump names', function () use ($wad_path) {
        $archive = Archive::open(File::open($wad_path, FileMode::READ));

        $archive->directory->each(function (ArchiveEntry $e) {
            expect($e->name)->not->toContain("\x00");
        });
    });
});
