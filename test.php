<?php

use Doom\Archive;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

require_once 'vendor/autoload.php';

$file = File::open('tests/data/test.wad', FileMode::READ);
$wad = Archive::open($file);

foreach ($wad->flats() as $flat) {
    printf("Flat: %s\n", $flat->name);
}

$pnames = $wad->patchTable();
foreach ($pnames as $patch) {
    printf("Patch: %s\n", $patch);
}

foreach ($wad->textureList() as $texture) {
    printf("Texture: %s\n", $texture->name);
    foreach ($texture->patches as $patch) {
        $name = $pnames[$patch->patch];
        printf("    Patch: %s @ %dx%d\n", 
            $name, $patch->origin_x, $patch->origin_y);
    }
}
