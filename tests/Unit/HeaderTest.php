<?php

use Doom\Archive;
use Doom\Header;
use Shufflingpixels\IO\BinaryReader;
use Shufflingpixels\IO\Buffer;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../data/test.wad';

describe('Header', function () use ($wad_path) {
    it('reads identification, num_lumps and directory_offset from a WAD file', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        expect($archive->header)->toBeInstanceOf(Header::class)
            ->and($archive->header->identification)->toBeIn(['IWAD', 'PWAD'])
            ->and($archive->header->num_lumps)->toBeGreaterThan(0)
            ->and($archive->header->directory_offset)->toBeGreaterThan(0);
    });

    it('throws on invalid identification', function () {
        $reader = new Buffer("XXXX\x00\x00\x00\x00\x00\x00\x00\x00");
        Header::read($reader);
    })->throws(\InvalidArgumentException::class);
});
