<?php

use Doom\Graphics\PatchTable;
use Doom\Graphics\TexturePatch;

describe('TexturePatch', function () {
    it('resolves patch name from PNAMES by index', function () {
        $placement = new TexturePatch(origin_x: 0, origin_y: 0, patch: 1);
        $table = new PatchTable(['SW4S0', 'SW4S1']);

        expect($placement->patchName($table))->toBe('SW4S1');
    });

    it('returns null when patch index is not present in PNAMES', function () {
        $placement = new TexturePatch(origin_x: 0, origin_y: 0, patch: 2);
        $table = new PatchTable(['SW4S0']);

        expect($placement->patchName($table))->toBeNull();
    });
});
