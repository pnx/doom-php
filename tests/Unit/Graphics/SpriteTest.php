<?php

use Doom\Archive;
use Doom\Graphics\Patch;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../../data/test.wad';

describe('Sprite', function () use ($wad_path) {
    beforeEach(function () use ($wad_path) {
        $archive       = Archive::read(File::open($wad_path, FileMode::READ));
        $this->sprites = $archive->sprites();
    });

    it('returns all sprites between S_START and S_END', function () {
        expect($this->sprites)->toHaveCount(41);
    });

    it('parses a 6-char name into sprite, frame, rotation with no mirror', function () {
        $sprite = $this->sprites->firstWhere('name', 'HEADA1');

        expect($sprite->sprite)->toBe('HEAD')
            ->and($sprite->frame)->toBe('A')
            ->and($sprite->rotation)->toBe(1)
            ->and($sprite->mirror_frame)->toBeNull()
            ->and($sprite->mirror_rotation)->toBeNull();
    });

    it('parses an 8-char name including mirror frame and rotation', function () {
        $sprite = $this->sprites->firstWhere('name', 'HEADA2A8');

        expect($sprite->sprite)->toBe('HEAD')
            ->and($sprite->frame)->toBe('A')
            ->and($sprite->rotation)->toBe(2)
            ->and($sprite->mirror_frame)->toBe('A')
            ->and($sprite->mirror_rotation)->toBe(8);
    });

    it('handles rotation 0 (no rotation info)', function () {
        $sprite = $this->sprites->firstWhere('name', 'HEADG0');

        expect($sprite->frame)->toBe('G')
            ->and($sprite->rotation)->toBe(0)
            ->and($sprite->mirror_frame)->toBeNull();
    });

    it('exposes the image as a Patch instance with valid dimensions', function () {
        $sprite = $this->sprites->firstWhere('name', 'HEADA1');

        expect($sprite->patch)->toBeInstanceOf(Patch::class)
            ->and($sprite->patch->width)->toBe(63)
            ->and($sprite->patch->height)->toBe(66);
    });

    it('Archive::sprites() returns sprites from test fixture WAD', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        expect($archive->sprites())->not->toBeEmpty();
    });
});
