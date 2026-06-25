<?php

use Doom\Archive;
use Doom\Graphics\PatchTable;
use Shufflingpixels\IO\BinaryReader;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../../data/test.wad';

describe('PatchTable', function () use ($wad_path) {
    beforeEach(function () use ($wad_path) {
        $archive = Archive::open(File::open($wad_path, FileMode::READ));
        $entry = $archive->directory->byName('PNAMES');

        $reader = new BinaryReader(File::open($wad_path, FileMode::READ));
        $reader->seek($entry->offset);

        $this->table = PatchTable::read($reader);
    });

    it('contains the expected number of patch names', function () {
        expect($this->table)->toHaveCount(3);
    });

    it('contains only non-empty strings without null bytes', function () {
        $this->table->each(function (string $name) {
            expect($name)->toBeString()->not->toBeEmpty()->not->toContain("\x00");
        });
    });

    it('contains the known patch names from the WAD', function () {
        expect($this->table->all())->toBe(['S3DUMMY', 'O18_0U_0', 'O18_0U_1']);
    });
});
