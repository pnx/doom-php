<?php

use Doom\Archive;
use Doom\Graphics\Patch;
use Shufflingpixels\IO\Buffer;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../../data/test.wad';

describe('Patch', function () use ($wad_path) {
    beforeEach(function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));
        $entry = $archive->directory->byName('SW4S0');

        expect($entry)->not->toBeNull();

        $this->patch = Patch::read($archive->readEntry($entry));
    });

    it('has positive width and height', function () {
        expect($this->patch->width)->toBeGreaterThan(0)
            ->and($this->patch->height)->toBeGreaterThan(0);
    });

    it('has one column per width unit', function () {
        expect($this->patch->columns)->toHaveCount($this->patch->width);
    });

    it('posts have valid top_delta and pixel length', function () {
        $this->patch->columns->each(function (array $posts) {
            foreach ($posts as $post) {
                expect($post['top_delta'])->toBeLessThan(0xFF);
                expect(strlen($post['pixels']))->toBeGreaterThan(0);
            }
        });
    });

    it('throws on a column offset that exceeds lump bounds', function () {
        // width=1, height=1, left=0, top=0, col_offset=9999 (past end of lump)
        $buffer = new Buffer("\x01\x00\x01\x00\x00\x00\x00\x00" . pack('V', 9999));
        Patch::read($buffer);
    })->throws(\InvalidArgumentException::class);
});
