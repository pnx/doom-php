<?php

use Doom\Archive;
use Doom\Graphics\Patch;
use Shufflingpixels\IO\BinaryReader;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../../data/test.wad';

describe('Patch', function () use ($wad_path) {
    beforeEach(function () use ($wad_path) {
        $archive = Archive::open(File::open($wad_path, FileMode::READ));
        $entry = $archive->directory->firstWhere('name', 'S3DUMMY');

        $reader = new BinaryReader(File::open($wad_path, FileMode::READ));
        $reader->seek($entry->offset);

        $this->patch = Patch::read($reader);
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
});
