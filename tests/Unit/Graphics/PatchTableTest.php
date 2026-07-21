<?php

use Doom\Archive;
use Doom\Graphics\PatchTable;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../../data/test.wad';

describe('PatchTable', function () use ($wad_path) {
    beforeEach(function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));
        $entry = $archive->directory->byName('PNAMES');

        $this->table = PatchTable::read($archive->readEntry($entry));
    });

    it('contains the expected number of patch names', function () {
        expect($this->table)->toHaveCount(6);
    });

    it('contains only non-empty strings without null bytes', function () {
        $this->table->each(function (string $name) {
            expect($name)->toBeString()->not->toBeEmpty()->not->toContain("\x00");
        });
    });

    it('contains the known patch names from the WAD', function () {
        expect($this->table->all())->toBe([
            'AQSUPP05',
            'AQSUPP01',
            'W46_38',
            'SW4S0',
            'SW4S1',
            'W31_1',
        ]);
    });
});
