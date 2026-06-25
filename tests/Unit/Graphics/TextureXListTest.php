<?php

use Doom\Archive;
use Doom\Graphics\Texture;
use Doom\Graphics\TexturePatch;
use Doom\Graphics\TextureXList;
use Shufflingpixels\IO\BinaryReader;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../../data/test.wad';

describe('TextureXList', function () use ($wad_path) {
    beforeEach(function () use ($wad_path) {
        $archive = Archive::open(File::open($wad_path, FileMode::READ));
        $entry = $archive->directory->byName('TEXTURE1');

        $this->list = TextureXList::read(BinaryReader::string($archive->readEntry($entry)));
    });

    it('contains the expected number of textures', function () {
        expect($this->list)->toHaveCount(2);
    });

    it('contains Texture instances', function () {
        $this->list->each(fn (Texture $t) => expect($t)->toBeInstanceOf(Texture::class));
    });

    it('textures have positive dimensions', function () {
        $this->list->each(function (Texture $t) {
            expect($t->width)->toBeGreaterThan(0)
                ->and($t->height)->toBeGreaterThan(0);
        });
    });

    it('textures have non-empty names without null bytes', function () {
        $this->list->each(function (Texture $t) {
            expect($t->name)->toBeString()->not->toBeEmpty()->not->toContain("\x00");
        });
    });

    it('patch placements are TexturePatch instances with valid indices', function () {
        $this->list->each(function (Texture $t) {
            expect($t->patches)->not->toBeEmpty();
            foreach ($t->patches as $p) {
                expect($p)->toBeInstanceOf(TexturePatch::class)
                    ->and($p->patch)->toBeGreaterThanOrEqual(0);
            }
        });
    });

    it('throws on a texture offset that exceeds lump bounds', function () {
        // count=1, offset=9999 (past end of lump)
        $data = pack('V', 1) . pack('V', 9999);
        TextureXList::read(BinaryReader::string($data));
    })->throws(\InvalidArgumentException::class);
});
