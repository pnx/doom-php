<?php

use Doom\Archive;
use Doom\ArchiveEntry;
use Doom\ArchiveNamespace;
use Doom\Directory;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../data/test.wad';

describe('Directory', function () use ($wad_path) {
    it('between() returns entries between named markers, excluding the markers', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        $patches = $archive->directory->between('P_START', 'P_END');

        expect($patches)->toBeInstanceOf(Directory::class)
            ->toHaveCount(6);

        expect($patches->pluck('name')->all())->toBe([
            'SW4S0',
            'SW4S1',
            'W31_1',
            'W46_38',
            'AQSUPP05',
            'AQSUPP01',
        ]);
    });

    it('between() does not include the marker lumps themselves', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        $archive->directory->between('P_START', 'P_END')->each(function (ArchiveEntry $e) {
            expect($e->name)->not->toBe('P_START')->not->toBe('P_END');
        });
    });

    it('between() returns an empty Directory when markers are absent', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        expect($archive->directory->between('X_START', 'X_END'))->toBeEmpty();
    });

    it('between() collects entries across multiple non-nested marker blocks', function () {
        $entries = new Directory([
            new ArchiveEntry('F_START', 0, 0),
            new ArchiveEntry('FLAT1',   0, 4096),
            new ArchiveEntry('F_END',   0, 0),
            new ArchiveEntry('OTHER',   0, 100),
            new ArchiveEntry('F_START', 0, 0),
            new ArchiveEntry('FLAT2',   0, 4096),
            new ArchiveEntry('F_END',   0, 0),
        ]);

        $result = $entries->between('F_START', 'F_END');

        expect($result)->toHaveCount(2);
        expect($result->pluck('name')->all())->toBe(['FLAT1', 'FLAT2']);
    });

    it('betweenNamespace() returns entries for PATCHES namespace markers', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        $patches = $archive->directory->betweenNamespace(ArchiveNamespace::PATCHES);

        expect($patches)->toBeInstanceOf(Directory::class);
        expect($patches->pluck('name')->all())
            ->toBe($archive->directory->between('P_START', 'P_END')->pluck('name')->all());
    });

    it('betweenNamespace() combines entries from all markers for a namespace family', function () {
        $entries = new Directory([
            new ArchiveEntry('F_START', 0, 0),
            new ArchiveEntry('FLAT1',   0, 4096),
            new ArchiveEntry('F_END',   0, 0),
            new ArchiveEntry('FF_START', 0, 0),
            new ArchiveEntry('FLAT2',   0, 4096),
            new ArchiveEntry('FF_END',  0, 0),
        ]);

        $result = $entries->betweenNamespace(ArchiveNamespace::FLAT);

        expect($result->pluck('name')->all())->toBe(['FLAT1', 'FLAT2']);
    });

    it('betweenNamespace() keeps collecting until archive end when end marker is missing', function () {
        $entries = new Directory([
            new ArchiveEntry('S_END',   0, 0),
            new ArchiveEntry('OUTSIDE', 0, 1),
            new ArchiveEntry('S_START', 0, 0),
            new ArchiveEntry('SPR1',    0, 1),
            new ArchiveEntry('SPR2',    0, 1),
        ]);

        $result = $entries->betweenNamespace(ArchiveNamespace::SPRITES);

        expect($result->pluck('name')->all())->toBe(['SPR1', 'SPR2']);
    });
});
