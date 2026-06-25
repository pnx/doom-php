<?php

use Doom\Archive;
use Doom\Graphics\Flat;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../../data/test.wad';

describe('Flat', function () use ($wad_path) {
    it('has a name and pixels', function () {
        $flat = new Flat(name: 'FLOOR0_1', pixels: str_repeat("\x00", 4096));

        expect($flat->name)->toBe('FLOOR0_1')
            ->and($flat->pixels)->toHaveLength(4096);
    });

    it('Archive::flats() returns an empty collection when F_START/F_END are absent', function () use ($wad_path) {
        $archive = Archive::open(File::open($wad_path, FileMode::READ));

        expect($archive->flats())->toBeEmpty();
    });
});
