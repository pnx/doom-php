<?php

use Doom\Archive;
use Doom\ArchiveEntry;
use Doom\ArchiveNamespace;
use Doom\Directory;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../data/test.wad';
$marks_wad_path = __DIR__ . '/../data/marks.wad';

describe('Directory', function () use ($wad_path, $marks_wad_path) {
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

    it('betweenNamespace() includes nested marker blocks within the same namespace family', function () {
        $entries = new Directory([
            new ArchiveEntry('F_START',  0, 0),
            new ArchiveEntry('FLAT1',    0, 4096),
            new ArchiveEntry('FLAT2',    0, 4096),
            new ArchiveEntry('FF_START', 0, 0),
            new ArchiveEntry('FLAT3',    0, 4096),
            new ArchiveEntry('FLAT4',    0, 4096),
            new ArchiveEntry('FF_END',   0, 0),
            new ArchiveEntry('F_END',    0, 0),
        ]);

        $result = $entries->betweenNamespace(ArchiveNamespace::FLAT);

        expect($result->pluck('name')->all())->toBe(['FLAT1', 'FLAT2', 'FLAT3', 'FLAT4']);
    });

    it('betweenNamespace() includes entries across multiple marker ranges and excludes outside lumps', function () {
        $entries = new Directory([
            new ArchiveEntry('F_START',  0, 0),
            new ArchiveEntry('FLAT1',    0, 4096),
            new ArchiveEntry('FLAT2',    0, 4096),
            new ArchiveEntry('F_END',    0, 0),
            new ArchiveEntry('IGNORED',  0, 4096),
            new ArchiveEntry('FF_START', 0, 0),
            new ArchiveEntry('FLAT3',    0, 4096),
            new ArchiveEntry('FLAT4',    0, 4096),
            new ArchiveEntry('FF_END',   0, 0),
        ]);

        $result = $entries->betweenNamespace(ArchiveNamespace::FLAT);

        expect($result->pluck('name')->all())->toBe(['FLAT1', 'FLAT2', 'FLAT3', 'FLAT4']);
    });

    it('betweenNamespace() resolves mismatched start/end markers in the same namespace family', function () {
        $entries = new Directory([
            new ArchiveEntry('F_START',  0, 0),
            new ArchiveEntry('FLAT1',    0, 4096),
            new ArchiveEntry('FF_END',   0, 0),
            new ArchiveEntry('FF_START', 0, 0),
            new ArchiveEntry('FLAT2',    0, 4096),
            new ArchiveEntry('F_END',    0, 0),
        ]);

        $result = $entries->betweenNamespace(ArchiveNamespace::FLAT);

        expect($result->pluck('name')->all())->toBe(['FLAT1', 'FLAT2']);
    });

    it('betweenNamespace() reads mismatched family markers from marks fixture WAD', function () use ($marks_wad_path) {
        $archive = Archive::read(File::open($marks_wad_path, FileMode::READ));

        $flats = $archive->directory->betweenNamespace(ArchiveNamespace::FLAT);
        $flat_names = $flats->pluck('name')->all();

        expect($flat_names)->toBe(['BLOOD1', 'BLOOD2', 'BLOOD3', 'CFMF09', 'CFMF05', 'CFMF07', 'CFMF10']);
        expect($flat_names)->not->toContain('TXT');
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
