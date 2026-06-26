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

        $this->table = PatchTable::read(BinaryReader::string($archive->readEntry($entry)));
    });

    it('contains the expected number of patch names', function () {
        expect($this->table)->toHaveCount(7);
    });

    it('contains only non-empty strings without null bytes', function () {
        $this->table->each(function (string $name) {
            expect($name)->toBeString()->not->toBeEmpty()->not->toContain("\x00");
        });
    });

    it('contains the known patch names from the WAD', function () {
        expect($this->table->all())->toBe([
            'S3DUMMY', 'O18_0U_0', 'O18_0U_1',
            'O19_1I_0', 'O19_1I_1', 'O19_18_1', 'O19_0U_1',
        ]);
    });
});
