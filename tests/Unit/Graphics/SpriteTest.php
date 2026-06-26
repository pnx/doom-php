<?php

use Doom\Archive;
use Doom\Graphics\Patch;
use Doom\Graphics\Sprite;
use Shufflingpixels\IO\BinaryReader;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../../data/test.wad';

// Minimal valid 1×1 patch: header (8 bytes) + col_offset (4 bytes) + post + sentinel
// col_offset points to byte 12 (right after header + offsets)
// post: top_delta=0, length=1, pad, pixel, pad, sentinel=0xFF
$minimal_patch = pack('vvvv', 1, 1, 0, 0)   // width, height, left_offset, top_offset
    . pack('V', 12)                           // column offset → byte 12
    . "\x00\x01\x00\x41\x00"                 // top_delta=0, len=1, pad, pixel 'A', pad
    . "\xFF";                                 // sentinel

describe('Sprite', function () use ($wad_path, $minimal_patch) {
    it('parses a 6-char name into sprite, frame, rotation with no mirror', function () use ($minimal_patch) {
        $sprite = Sprite::read('TROOA1', BinaryReader::string($minimal_patch));

        expect($sprite->name)->toBe('TROOA1')
            ->and($sprite->sprite)->toBe('TROO')
            ->and($sprite->frame)->toBe('A')
            ->and($sprite->rotation)->toBe(1)
            ->and($sprite->mirror_frame)->toBeNull()
            ->and($sprite->mirror_rotation)->toBeNull();
    });

    it('parses an 8-char name including mirror frame and rotation', function () use ($minimal_patch) {
        $sprite = Sprite::read('TROOA2A8', BinaryReader::string($minimal_patch));

        expect($sprite->name)->toBe('TROOA2A8')
            ->and($sprite->sprite)->toBe('TROO')
            ->and($sprite->frame)->toBe('A')
            ->and($sprite->rotation)->toBe(2)
            ->and($sprite->mirror_frame)->toBe('A')
            ->and($sprite->mirror_rotation)->toBe(8);
    });

    it('exposes the parsed image as a Patch instance', function () use ($minimal_patch) {
        $sprite = Sprite::read('TROOA1', BinaryReader::string($minimal_patch));

        expect($sprite->patch)->toBeInstanceOf(Patch::class)
            ->and($sprite->patch->width)->toBe(1)
            ->and($sprite->patch->height)->toBe(1);
    });

    it('Archive::sprites() returns an empty collection when S_START/S_END are absent', function () use ($wad_path) {
        $archive = Archive::open(File::open($wad_path, FileMode::READ));

        expect($archive->sprites())->toBeEmpty();
    });
});
