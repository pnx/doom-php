<?php

use Doom\Archive;
use Doom\Render\FlatRenderer;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

require_once 'vendor/autoload.php';

$file = File::open($argv[1], FileMode::READ);
$wad = Archive::read($file);

$flat_renderer = new FlatRenderer();
$flat_output_dir = __DIR__ . '/output/flats';

if (! is_dir($flat_output_dir) && ! mkdir($flat_output_dir, 0755, true) && ! is_dir($flat_output_dir)) {
    throw new RuntimeException("Unable to create output directory: {$flat_output_dir}");
}

if (! is_writable($flat_output_dir)) {
    throw new RuntimeException("Output directory is not writable: {$flat_output_dir}");
}

foreach ($wad->flats() as $flat) {
    $safe_name = preg_replace('/[^A-Za-z0-9_.-]/', '_', $flat->name) ?? 'flat';
    $output_path = $flat_output_dir . '/' . $safe_name . '.png';

    $png = $flat_renderer->toPng($flat);
    $bytes = file_put_contents($output_path, $png);

    if ($bytes === false) {
        throw new RuntimeException("Failed to write flat image: {$output_path}");
    }

    printf("Flat: %s\n", $flat->name);
    printf("  Rendered: %s\n", $output_path);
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

foreach ($wad->sprites() as $sprite) {
    printf("Sprite: %s\n", $sprite->name);
}
