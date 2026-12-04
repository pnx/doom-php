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
    it('parses the namespaces and graphics in the marks fixture', function () {
        $archive = Archive::read(File::open(__DIR__ . '/../data/marks.wad', FileMode::READ));

        expect($archive->header->identification)->toBe('PWAD');
        expect($archive->directory)->toHaveCount(27);

        $flats = $archive->flats();
        expect($flats->pluck('name')->all())->toBe([
            'BLOOD1', 'BLOOD2', 'BLOOD3', 'CFMF09', 'CFMF05', 'CFMF07', 'CFMF10',
        ]);
        $flats->each(fn ($flat) => expect($flat->pixels)->toHaveLength(4096));
        expect(hash('sha256', $flats->first()->pixels))
            ->toBe('52f0b5988a456d30720dd19ae76f94dfd7a3d2329d144774ce71a8e694a0aa14');

        expect($archive->sprites()->pluck('name')->all())->toBe(['SMRTA0', 'SMRTB0', 'SMRTC0', 'SMRTD0']);
        expect($archive->patchTable()->all())->toBe(['AQSUPP05', 'AQSUPP01']);
        $texture = $archive->textureList()->first();
        expect($texture->name)->toBe('TEX1');
        expect([$texture->width, $texture->height])->toBe([64, 128]);
        expect($texture->patches)->toHaveCount(3);
        foreach ($texture->patches as $patch) {
            expect($archive->resolveTexturePatch($patch))->toBeInstanceOf(Patch::class);
        }
    });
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
