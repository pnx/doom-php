<?php

declare(strict_types=1);

use Doom\Graphics\DoomPalette;
use Doom\Graphics\Palette;
use Doom\Graphics\Patch;
use Doom\Graphics\Texture;
use Doom\Graphics\TexturePatch;
use Doom\Render\TextureRenderer;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

function texture_render_test_skip_if_gd_missing(TestCase $test): void
{
    if (! extension_loaded('gd')) {
        $test->markTestSkipped('GD extension is required for TextureRenderer tests.');
    }
}

function texture_render_test_patch(): Patch
{
    return new Patch(
        width: 2,
        height: 2,
        left_offset: 0,
        top_offset: 0,
        columns: new Collection([
            [
                ['top_delta' => 0, 'pixels' => "\x01\x02"],
            ],
            [],
        ]),
    );
}

function texture_render_test_texture(): Texture
{
    return new Texture(
        name: 'TEX01',
        width: 2,
        height: 2,
        patches: [new TexturePatch(origin_x: 0, origin_y: 0, patch: 0)],
    );
}

function texture_render_test_custom_palette(): Palette
{
    $palette = DoomPalette::default()->toArray();
    $palette[1] = [255, 0, 0];
    $palette[2] = [0, 255, 0];

    return new Palette($palette);
}

describe('TextureRenderer', function () {
    it('renders a texture to PNG bytes', function () {
        texture_render_test_skip_if_gd_missing($this);

        $renderer = new TextureRenderer(DoomPalette::default());
        $texture = texture_render_test_texture();

        $png = $renderer->toPng($texture, [0 => texture_render_test_patch()]);

        expect(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n");

        $info = getimagesizefromstring($png);

        expect($info)->toBeArray();
        expect($info[0])->toBe(2)
            ->and($info[1])->toBe(2)
            ->and($info[2])->toBe(IMAGETYPE_PNG);
    });

    it('renders a texture to JPEG bytes', function () {
        texture_render_test_skip_if_gd_missing($this);

        $renderer = new TextureRenderer(DoomPalette::default());
        $texture = texture_render_test_texture();

        $jpeg = $renderer->toJpeg($texture, [0 => texture_render_test_patch()], 85);

        expect(substr($jpeg, 0, 3))->toBe("\xFF\xD8\xFF");

        $info = getimagesizefromstring($jpeg);

        expect($info)->toBeArray();
        expect($info[0])->toBe(2)
            ->and($info[1])->toBe(2)
            ->and($info[2])->toBe(IMAGETYPE_JPEG);
    });

    it('renders a texture to fixed PNG dimensions when target size is provided', function () {
        texture_render_test_skip_if_gd_missing($this);

        $renderer = new TextureRenderer(DoomPalette::default());
        $texture = texture_render_test_texture();

        $png = $renderer->toPng($texture, [0 => texture_render_test_patch()], -1, 7, 3);
        $info = getimagesizefromstring($png);

        expect($info)->toBeArray();
        expect($info[0])->toBe(7)
            ->and($info[1])->toBe(3)
            ->and($info[2])->toBe(IMAGETYPE_PNG);
    });

    it('applies provided palette and texture patch placement', function () {
        texture_render_test_skip_if_gd_missing($this);

        $renderer = new TextureRenderer(texture_render_test_custom_palette());
        $texture = texture_render_test_texture();

        $png = $renderer->toPng($texture, [0 => texture_render_test_patch()]);
        $image = imagecreatefromstring($png);

        expect($image)->not->toBeFalse();

        $first = imagecolorat($image, 0, 0);
        $second = imagecolorat($image, 0, 1);

        expect(($first >> 16) & 0xFF)->toBe(255)
            ->and(($first >> 8) & 0xFF)->toBe(0)
            ->and($first & 0xFF)->toBe(0);

        expect(($second >> 16) & 0xFF)->toBe(0)
            ->and(($second >> 8) & 0xFF)->toBe(255)
            ->and($second & 0xFF)->toBe(0);
    });

    it('uses the provided Doom palette when rendering', function () {
        texture_render_test_skip_if_gd_missing($this);

        $renderer = new TextureRenderer(DoomPalette::default());
        $texture = texture_render_test_texture();

        $png = $renderer->toPng($texture, [0 => texture_render_test_patch()]);
        $image = imagecreatefromstring($png);

        expect($image)->not->toBeFalse();

        $value = imagecolorat($image, 0, 0);
        [$expectedRed, $expectedGreen, $expectedBlue] = DoomPalette::default()->colorAt(1);

        expect(($value >> 16) & 0xFF)->toBe($expectedRed)
            ->and(($value >> 8) & 0xFF)->toBe($expectedGreen)
            ->and($value & 0xFF)->toBe($expectedBlue);
    });

    it('keeps unresolved texture patches transparent in PNG output', function () {
        texture_render_test_skip_if_gd_missing($this);

        $renderer = new TextureRenderer(DoomPalette::default());
        $texture = texture_render_test_texture();

        $png = $renderer->toPng($texture, []);
        $image = imagecreatefromstring($png);

        expect($image)->not->toBeFalse();

        $pixel = imagecolorat($image, 0, 0);
        $alpha = ($pixel >> 24) & 0x7F;

        expect($alpha)->toBe(127);
    });

    it('fills unresolved texture patches with JPEG background color', function () {
        texture_render_test_skip_if_gd_missing($this);

        $renderer = new TextureRenderer(DoomPalette::default());
        $texture = texture_render_test_texture();

        $jpeg = $renderer->toJpeg($texture, [], 100, [12, 34, 56]);
        $image = imagecreatefromstring($jpeg);

        expect($image)->not->toBeFalse();

        $pixel = imagecolorat($image, 0, 0);
        $red = ($pixel >> 16) & 0xFF;
        $green = ($pixel >> 8) & 0xFF;
        $blue = $pixel & 0xFF;

        expect(abs($red - 12))->toBeLessThanOrEqual(5);
        expect(abs($green - 34))->toBeLessThanOrEqual(5);
        expect(abs($blue - 56))->toBeLessThanOrEqual(5);
    });

    it('throws when texture dimensions are invalid', function () {
        texture_render_test_skip_if_gd_missing($this);

        $renderer = new TextureRenderer(DoomPalette::default());
        $texture = new Texture(name: 'BAD', width: 0, height: 2, patches: []);

        expect(fn () => $renderer->toPng($texture, []))
            ->toThrow(InvalidArgumentException::class, 'Texture width and height must be greater than zero.');
    });

    it('throws when constructor palette argument is not a Palette object', function () {
        expect(fn () => new TextureRenderer([[0, 0, 0]]))
            ->toThrow(TypeError::class);
    });

    it('throws when JPEG background is not an RGB triplet', function () {
        $renderer = new TextureRenderer(DoomPalette::default());
        $texture = texture_render_test_texture();

        expect(fn () => $renderer->toJpeg($texture, [], 90, [0, 0]))
            ->toThrow(InvalidArgumentException::class, 'JPEG background must be an RGB triplet.');
    });

    it('throws when only one fixed target dimension is provided', function () {
        texture_render_test_skip_if_gd_missing($this);

        $renderer = new TextureRenderer(DoomPalette::default());
        $texture = texture_render_test_texture();

        expect(fn () => $renderer->toPng($texture, [0 => texture_render_test_patch()], -1, 7, null))
            ->toThrow(InvalidArgumentException::class, 'texture target width and height must both be provided.');
    });

    it('throws when resolved texture patch is not a Patch instance', function () {
        texture_render_test_skip_if_gd_missing($this);

        $renderer = new TextureRenderer(DoomPalette::default());
        $texture = texture_render_test_texture();

        expect(fn () => $renderer->toPng($texture, [0 => 'not-a-patch']))
            ->toThrow(InvalidArgumentException::class, 'must be a Patch instance.');
    });
});
