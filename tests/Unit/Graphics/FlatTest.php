<?php

use Doom\Archive;
use Doom\Graphics\Flat;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../../data/test.wad';
$marks_wad_path = __DIR__ . '/../../data/marks.wad';

describe('Flat', function () use ($wad_path, $marks_wad_path) {
    it('has a name and pixels', function () {
        $flat = new Flat(name: 'FLOOR0_1', pixels: str_repeat("\x00", 4096));

        expect($flat->name)->toBe('FLOOR0_1')
            ->and($flat->pixels)->toHaveLength(4096);
    });

    it('Archive::flats() returns all flats across multiple F_START/F_END blocks', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        expect($archive->flats())->toHaveCount(7);
    });

    it('Archive::flats() returns Flat instances with correct names and pixel sizes', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));
        $flats = $archive->flats();

        expect($flats->map(fn (Flat $f) => $f->name)->values()->all())
            ->toBe(['BLOOD1', 'BLOOD2', 'BLOOD3', 'FWATER1', 'FWATER2', 'FWATER3', 'FWATER4']);

        $flats->each(fn (Flat $f) => expect(strlen($f->pixels))->toBe(4096));
    });

    it('Archive::flats() returns an empty collection when F_START/F_END are absent', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        expect($archive->directory->between('X_START', 'X_END'))->toBeEmpty();
    });

    it('Archive::flats() includes entries from F/FF namespace family markers', function () use ($marks_wad_path) {
        $archive = Archive::read(File::open($marks_wad_path, FileMode::READ));

        expect($archive->flats()->map(fn (Flat $f) => $f->name)->values()->all())
            ->toBe(['BLOOD1', 'BLOOD2', 'BLOOD3', 'CFMF09', 'CFMF05', 'CFMF07', 'CFMF10']);
    });
});
