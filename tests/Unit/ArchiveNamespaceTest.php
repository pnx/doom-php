<?php

use Doom\ArchiveNamespace;

describe('ArchiveNamespace', function () {
    it('defines expected base names for flat namespace', function () {
        expect(ArchiveNamespace::FLAT->names())->toBe(['F', 'FF']);
    });

    it('defines expected base names for sprites namespace', function () {
        expect(ArchiveNamespace::SPRITES->names())->toBe(['S', 'SS']);
    });

    it('defines expected base names for patches namespace', function () {
        expect(ArchiveNamespace::PATCHES->names())->toBe(['P', 'PP']);
    });
});
