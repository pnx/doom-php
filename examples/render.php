<?php

use Doom\Archive;
use Doom\Graphics\DoomPalette;
use Doom\Graphics\Palette;
use Doom\Graphics\Patch;
use Doom\Render\FlatRenderer;
use Doom\Render\PatchRenderer;
use Doom\Render\SpriteGifRenderer;
use Doom\Render\TextureRenderer;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

require_once 'vendor/autoload.php';

function ensure_output_dir(string $path): void
{
    if (! is_dir($path) && ! mkdir($path, 0755, true) && ! is_dir($path)) {
        throw new RuntimeException("Unable to create output directory: {$path}");
    }

    if (! is_writable($path)) {
        throw new RuntimeException("Output directory is not writable: {$path}");
    }
}

function safe_output_name(string $name, string $fallback): string
{
    return preg_replace('/[^A-Za-z0-9_.-]/', '_', $name) ?? $fallback;
}

$file = File::open($argv[1], FileMode::READ);
$wad = Archive::read($file);

$pal = DoomPalette::default();

$flat_renderer = new FlatRenderer($pal);
$patch_renderer = new PatchRenderer($pal);
$sprite_renderer = new SpriteGifRenderer($pal);
$texture_renderer = new TextureRenderer($pal);

$basePath = getcwd() . '/output';

$flat_output_dir = "$basePath/flats";
$patch_output_dir = "$basePath/patches";
$sprite_output_dir = "$basePath/sprites";
$texture_output_dir = "$basePath/textures";

ensure_output_dir($flat_output_dir);
ensure_output_dir($patch_output_dir);
ensure_output_dir($sprite_output_dir);
ensure_output_dir($texture_output_dir);

foreach ($wad->flats() as $flat) {
    $safe_name = safe_output_name($flat->name, 'flat');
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

foreach ($pnames as $index => $patch_name) {
    printf("Patch: %s\n", $patch_name);

    $patch = $wad->patch($patch_name);

    if ($patch === null) {
        printf("  Skipped: no renderable lump found\n");
        continue;
    }

    $output_path = $patch_output_dir . '/' . safe_output_name($patch_name, 'patch') . '.png';

    $png = $patch_renderer->toPng($patch);
    $bytes = file_put_contents($output_path, $png);

    if ($bytes === false) {
        throw new RuntimeException("Failed to write patch image: {$output_path}");
    }

    printf("  Rendered: %s\n", $output_path);
}

foreach ($wad->textureList() as $texture) {
    printf("Texture: %s\n", $texture->name);

    $resolved_patches = [];
    foreach ($texture->patches as $tex_patch) {
        $resolved = $wad->resolveTexturePatch($tex_patch, $pnames);

        if ($resolved === null) {
            continue;
        }

        $resolved_patches[$placement->patch] = $resolved;
    }

    $output_path = $texture_output_dir . '/' . safe_output_name($texture->name, 'texture') . '.png';
    $png = $texture_renderer->toPng($texture, $resolved_patches);
    $bytes = file_put_contents($output_path, $png);

    if ($bytes === false) {
        throw new RuntimeException("Failed to write texture image: {$output_path}");
    }

    printf("  Rendered: %s\n", $output_path);

    foreach ($texture->patches as $patch) {
        $name = $pnames[$patch->patch] ?? 'UNKNOWN';
        printf("    Patch: %s @ %dx%d\n", 
            $name, $patch->origin_x, $patch->origin_y);
    }
}

foreach ($wad->sprites()->groupBy('sprite') as $sprite_name => $sprites) {
    $safe_name = safe_output_name((string) $sprite_name, 'sprite');
    $output_path = $sprite_output_dir . '/' . $safe_name . '.gif';

    $gif = $sprite_renderer->toGif($sprites->all(), 25);
    $bytes = file_put_contents($output_path, $gif);

    if ($bytes === false) {
        throw new RuntimeException("Failed to write sprite GIF: {$output_path}");
    }

    printf("Sprite: %s\n", $sprite_name);
    printf("  Rendered: %s\n", $output_path);
}
