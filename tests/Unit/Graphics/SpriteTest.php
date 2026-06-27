<?php

use Doom\Archive;
use Doom\Graphics\Patch;
use Doom\Graphics\Sprite;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path        = __DIR__ . '/../../data/test.wad';
$sprite_wad_path = __DIR__ . '/../../data/hhound.wad';

describe('Sprite', function () use ($wad_path, $sprite_wad_path) {
    beforeEach(function () use ($sprite_wad_path) {
        $archive      = Archive::read(File::open($sprite_wad_path, FileMode::READ));
        $this->sprites = $archive->sprites();
    });

    it('returns all sprites between S_START and S_END', function () {
        expect($this->sprites)->toHaveCount(78);
    });

    it('parses a 6-char name into sprite, frame, rotation with no mirror', function () {
        $sprite = $this->sprites->firstWhere('name', 'VILEA1');

        expect($sprite->sprite)->toBe('VILE')
            ->and($sprite->frame)->toBe('A')
            ->and($sprite->rotation)->toBe(1)
            ->and($sprite->mirror_frame)->toBeNull()
            ->and($sprite->mirror_rotation)->toBeNull();
    });

    it('parses an 8-char name including mirror frame and rotation', function () {
        $sprite = $this->sprites->firstWhere('name', 'VILEA2A8');

        expect($sprite->sprite)->toBe('VILE')
            ->and($sprite->frame)->toBe('A')
            ->and($sprite->rotation)->toBe(2)
            ->and($sprite->mirror_frame)->toBe('A')
            ->and($sprite->mirror_rotation)->toBe(8);
    });

    it('handles rotation 0 (no rotation info)', function () {
        $sprite = $this->sprites->firstWhere('name', 'VILEM0');

        expect($sprite->frame)->toBe('M')
            ->and($sprite->rotation)->toBe(0)
            ->and($sprite->mirror_frame)->toBeNull();
    });

    it('exposes the image as a Patch instance with valid dimensions', function () {
        $sprite = $this->sprites->firstWhere('name', 'VILEA1');

        expect($sprite->patch)->toBeInstanceOf(Patch::class)
            ->and($sprite->patch->width)->toBe(192)
            ->and($sprite->patch->height)->toBe(128);
    });

    it('Archive::sprites() returns an empty collection when S_START/S_END are absent', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        expect($archive->sprites())->toBeEmpty();
    });
});
