<?php

declare(strict_types=1);

use Doom\Graphics\DoomPalette;
use Doom\Graphics\Palette;
use Doom\Graphics\Patch;
use Doom\Render\PatchRenderer;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

function patch_render_test_skip_if_gd_missing(TestCase $test): void
{
    if (! extension_loaded('gd')) {
        $test->markTestSkipped('GD extension is required for PatchRenderer tests.');
    }
}

function patch_render_test_fixture_patch(): Patch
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

function patch_render_test_custom_palette(): Palette
{
    $palette = DoomPalette::default()->toArray();
    $palette[1] = [255, 0, 0];
    $palette[2] = [0, 255, 0];

    return new Palette($palette);
}

describe('PatchRenderer', function () {
    it('renders a patch to PNG bytes', function () {
        patch_render_test_skip_if_gd_missing($this);

        $renderer = new PatchRenderer(DoomPalette::default());
        $patch = patch_render_test_fixture_patch();

        $png = $renderer->toPng($patch);

        expect(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n");

        $info = getimagesizefromstring($png);

        expect($info)->toBeArray();
        expect($info[0])->toBe(2)
            ->and($info[1])->toBe(2)
            ->and($info[2])->toBe(IMAGETYPE_PNG);
    });

    it('renders a patch to JPEG bytes', function () {
        patch_render_test_skip_if_gd_missing($this);

        $renderer = new PatchRenderer(DoomPalette::default());
        $patch = patch_render_test_fixture_patch();

        $jpeg = $renderer->toJpeg($patch, 85);

        expect(substr($jpeg, 0, 3))->toBe("\xFF\xD8\xFF");

        $info = getimagesizefromstring($jpeg);

        expect($info)->toBeArray();
        expect($info[0])->toBe(2)
            ->and($info[1])->toBe(2)
            ->and($info[2])->toBe(IMAGETYPE_JPEG);
    });

    it('renders a patch to fixed PNG dimensions when target size is provided', function () {
        patch_render_test_skip_if_gd_missing($this);

        $renderer = new PatchRenderer(DoomPalette::default());
        $patch = patch_render_test_fixture_patch();

        $png = $renderer->toPng($patch, -1, 6, 4);
        $info = getimagesizefromstring($png);

        expect($info)->toBeArray();
        expect($info[0])->toBe(6)
            ->and($info[1])->toBe(4)
            ->and($info[2])->toBe(IMAGETYPE_PNG);
    });

    it('applies the provided palette indexes when rendering', function () {
        patch_render_test_skip_if_gd_missing($this);

        $renderer = new PatchRenderer(patch_render_test_custom_palette());
        $patch = patch_render_test_fixture_patch();

        $png = $renderer->toPng($patch);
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

    it('keeps empty patch columns transparent in PNG output', function () {
        patch_render_test_skip_if_gd_missing($this);

        $renderer = new PatchRenderer(DoomPalette::default());
        $patch = patch_render_test_fixture_patch();

        $png = $renderer->toPng($patch);
        $image = imagecreatefromstring($png);

        expect($image)->not->toBeFalse();

        $transparentPixel = imagecolorat($image, 1, 0);
        $alpha = ($transparentPixel >> 24) & 0x7F;

        expect($alpha)->toBe(127);
    });

    it('fills empty patch columns with JPEG background color', function () {
        patch_render_test_skip_if_gd_missing($this);

        $renderer = new PatchRenderer(DoomPalette::default());
        $patch = patch_render_test_fixture_patch();

        $jpeg = $renderer->toJpeg($patch, 100, [12, 34, 56]);
        $image = imagecreatefromstring($jpeg);

        expect($image)->not->toBeFalse();

        $backgroundPixel = imagecolorat($image, 1, 0);
        $red = ($backgroundPixel >> 16) & 0xFF;
        $green = ($backgroundPixel >> 8) & 0xFF;
        $blue = $backgroundPixel & 0xFF;

        expect(abs($red - 12))->toBeLessThanOrEqual(5);
        expect(abs($green - 34))->toBeLessThanOrEqual(5);
        expect(abs($blue - 56))->toBeLessThanOrEqual(5);
    });

    it('throws when JPEG background is not an RGB triplet', function () {
        $renderer = new PatchRenderer(DoomPalette::default());
        $patch = patch_render_test_fixture_patch();

        expect(fn () => $renderer->toJpeg($patch, 90, [0, 0]))
            ->toThrow(InvalidArgumentException::class, 'JPEG background must be an RGB triplet.');
    });

    it('throws when patch dimensions are invalid', function () {
        patch_render_test_skip_if_gd_missing($this);

        $renderer = new PatchRenderer(DoomPalette::default());
        $patch = new Patch(width: 0, height: 2, left_offset: 0, top_offset: 0, columns: new Collection());

        expect(fn () => $renderer->toPng($patch))
            ->toThrow(InvalidArgumentException::class, 'Patch width and height must be greater than zero.');
    });

    it('throws when fixed target dimensions are non-positive', function () {
        patch_render_test_skip_if_gd_missing($this);

        $renderer = new PatchRenderer(DoomPalette::default());
        $patch = patch_render_test_fixture_patch();

        expect(fn () => $renderer->toPng($patch, -1, 0, 2))
            ->toThrow(InvalidArgumentException::class, 'patch target width and height must be greater than zero.');
    });

    it('throws when constructor palette argument is not a Palette object', function () {
        expect(fn () => new PatchRenderer([[0, 0, 0]]))
            ->toThrow(TypeError::class);
    });
});
