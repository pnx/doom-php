<?php

use Doom\Archive;
use Doom\ArchiveEntry;
use Doom\Directory;
use Doom\Graphics\Patch;
use Doom\Graphics\PatchTable;
use Doom\Graphics\TexturePatch;
use Doom\Graphics\TextureXList;
use Shufflingpixels\IO\Buffer;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

$wad_path = __DIR__ . '/../data/test.wad';

describe('Archive', function () use ($wad_path) {
    it('opens a WAD file and populates a directory', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        expect($archive->directory)->toBeInstanceOf(Directory::class);
        expect($archive->directory)->toHaveCount($archive->header->num_lumps);
        expect($archive->directory->first())->toBeInstanceOf(ArchiveEntry::class);
    });

    it('reads lump data for a non-empty entry', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        $entry = $archive->directory->first(fn (ArchiveEntry $e) => $e->size > 0);

        expect($entry)->not->toBeNull();
        expect($archive->readEntryString($entry))->toBeString()->toHaveLength($entry->size);
    });

    it('returns a PatchTable when PNAMES lump exists', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        expect($archive->patchTable())->toBeInstanceOf(PatchTable::class)->not->toBeEmpty();
    });

    it('returns an empty PatchTable from patchTable() when PNAMES is absent', function () {
        $buffer = new Buffer("IWAD\x00\x00\x00\x00\x0c\x00\x00\x00");
        $archive = Archive::read($buffer);

        expect($archive->patchTable())
            ->toBeInstanceOf(PatchTable::class)
            ->toBeEmpty();
    });

    it('returns a TextureXList when TEXTURE1 lump exists', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        expect($archive->textureList())->toBeInstanceOf(TextureXList::class)->not->toBeEmpty();
    });

    it('returns an empty TextureXList from textureList() when the lump is absent', function () {
        $buffer = new Buffer("IWAD\x00\x00\x00\x00\x0c\x00\x00\x00");
        $archive = Archive::read($buffer);

        expect($archive->textureList())
            ->toBeInstanceOf(TextureXList::class)
            ->toBeEmpty();
    });

    it('returns merged textures from textureLists() across a lump range', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        $texture1 = $archive->textureList(1);
        $texture2 = $archive->textureList(2);
        $merged = $archive->textureLists(1, 2);

        expect($merged)->toBeInstanceOf(TextureXList::class);
        expect($merged)->toHaveCount($texture1->count() + $texture2->count());
        expect($merged->pluck('name')->all())
            ->toBe(array_merge($texture1->pluck('name')->all(), $texture2->pluck('name')->all()));
    });

    it('resolves a patch lump by name', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        expect($archive->patch('SW4S0'))->toBeInstanceOf(Patch::class);
    });

    it('returns null when patch lump is missing', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        expect($archive->patch('DOES_NOT'))->toBeNull();
    });

    it('can report whether a patch lump exists by name', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        expect($archive->hasPatch('SW4S0'))->toBeTrue();
        expect($archive->hasPatch('DOES_NOT'))->toBeFalse();
    });

    it('resolves a TexturePatch to Patch via PNAMES', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));
        $placement = new TexturePatch(origin_x: 0, origin_y: 0, patch: 3);

        expect($archive->resolveTexturePatch($placement))->toBeInstanceOf(Patch::class);
    });

    it('returns null when TexturePatch index is not present in PNAMES', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));
        $placement = new TexturePatch(origin_x: 0, origin_y: 0, patch: 5);
        $table = new PatchTable(['SW4S0']);

        expect($archive->resolveTexturePatch($placement, $table))->toBeNull();
    });

    it('returns null when TexturePatch name exists in PNAMES but lump is missing', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));
        $placement = new TexturePatch(origin_x: 0, origin_y: 0, patch: 0);
        $table = new PatchTable(['MISSING_PATCH']);

        expect($archive->resolveTexturePatch($placement, $table))->toBeNull();
    });

    it('can report whether a TexturePatch is resolved', function () use ($wad_path) {
        $archive = Archive::read(File::open($wad_path, FileMode::READ));

        $resolved = new TexturePatch(origin_x: 0, origin_y: 0, patch: 3);
        $unresolved = new TexturePatch(origin_x: 0, origin_y: 0, patch: 0);
        $missingTable = new PatchTable(['MISSING_PATCH']);

        expect($archive->isTexturePatchResolved($resolved))->toBeTrue();
        expect($archive->isTexturePatchResolved($unresolved, $missingTable))->toBeFalse();
    });
});
