<?php

declare(strict_types=1);

use Doom\Graphics\Flat;
use Doom\Graphics\DoomPalette;
use Doom\Render\FlatRenderer;
use PHPUnit\Framework\TestCase;

function render_test_skip_if_gd_missing(TestCase $test): void
{
    if (! extension_loaded('gd')) {
        $test->markTestSkipped('GD extension is required for FlatRenderer tests.');
    }
}

function render_test_gradient_pixels(): string
{
    $pixels = '';

    for ($i = 0; $i < 4096; $i++) {
        $pixels .= chr($i % 256);
    }

    return $pixels;
}

function render_test_palette_with_red_index_one(): array
{
    $palette = DoomPalette::default()->toArray();
    $palette[1] = [255, 0, 0];

    return $palette;
}

describe('FlatRenderer', function () {
    it('renders a flat to PNG bytes', function () {
        render_test_skip_if_gd_missing($this);

        $renderer = new FlatRenderer();
        $flat = new Flat(name: 'TESTFLAT', pixels: render_test_gradient_pixels());

        $png = $renderer->toPng($flat);

        expect(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n");

        $info = getimagesizefromstring($png);

        expect($info)->toBeArray();
        expect($info[0])->toBe(64)
            ->and($info[1])->toBe(64)
            ->and($info[2])->toBe(IMAGETYPE_PNG);
    });

    it('renders a flat to JPEG bytes', function () {
        render_test_skip_if_gd_missing($this);

        $renderer = new FlatRenderer();
        $flat = new Flat(name: 'TESTFLAT', pixels: render_test_gradient_pixels());

        $jpeg = $renderer->toJpeg($flat, 85);

        expect(substr($jpeg, 0, 3))->toBe("\xFF\xD8\xFF");

        $info = getimagesizefromstring($jpeg);

        expect($info)->toBeArray();
        expect($info[0])->toBe(64)
            ->and($info[1])->toBe(64)
            ->and($info[2])->toBe(IMAGETYPE_JPEG);
    });

    it('renders a flat to fixed PNG dimensions when target size is provided', function () {
        render_test_skip_if_gd_missing($this);

        $renderer = new FlatRenderer();
        $flat = new Flat(name: 'TESTFLAT', pixels: render_test_gradient_pixels());

        $png = $renderer->toPng($flat, -1, 128, 32);
        $info = getimagesizefromstring($png);

        expect($info)->toBeArray();
        expect($info[0])->toBe(128)
            ->and($info[1])->toBe(32)
            ->and($info[2])->toBe(IMAGETYPE_PNG);
    });

    it('applies the provided palette indexes when rendering', function () {
        render_test_skip_if_gd_missing($this);

        $renderer = new FlatRenderer(render_test_palette_with_red_index_one());
        $flat = new Flat(name: 'TESTFLAT', pixels: "\x01" . str_repeat("\x00", 4095));

        $png = $renderer->toPng($flat);
        $image = imagecreatefromstring($png);

        expect($image)->not->toBeFalse();

        $value = imagecolorat($image, 0, 0);

        expect(($value >> 16) & 0xFF)->toBe(255)
            ->and(($value >> 8) & 0xFF)->toBe(0)
            ->and($value & 0xFF)->toBe(0);
    });

    it('uses the default Doom palette when no palette is provided', function () {
        render_test_skip_if_gd_missing($this);

        $renderer = new FlatRenderer();
        $flat = new Flat(name: 'TESTFLAT', pixels: "\x01" . str_repeat("\x00", 4095));

        $png = $renderer->toPng($flat);
        $image = imagecreatefromstring($png);

        expect($image)->not->toBeFalse();

        $value = imagecolorat($image, 0, 0);
        [$expectedRed, $expectedGreen, $expectedBlue] = DoomPalette::default()->colorAt(1);

        expect(($value >> 16) & 0xFF)->toBe($expectedRed)
            ->and(($value >> 8) & 0xFF)->toBe($expectedGreen)
            ->and($value & 0xFF)->toBe($expectedBlue);
    });

    it('throws when flat pixel data is not 4096 bytes', function () {
        render_test_skip_if_gd_missing($this);

        $renderer = new FlatRenderer();
        $flat = new Flat(name: 'BADFLAT', pixels: str_repeat("\x00", 4095));

        expect(fn () => $renderer->toPng($flat))
            ->toThrow(InvalidArgumentException::class, 'Flat pixels must contain exactly 4096 bytes.');
    });

    it('throws when palette size is not 256 colors', function () {
        $palette = [[0, 0, 0]];

        expect(fn () => new FlatRenderer($palette))
            ->toThrow(InvalidArgumentException::class, 'Palette must contain exactly 256 colors.');
    });

    it('throws when only one fixed target dimension is provided', function () {
        render_test_skip_if_gd_missing($this);

        $renderer = new FlatRenderer();
        $flat = new Flat(name: 'TESTFLAT', pixels: render_test_gradient_pixels());

        expect(fn () => $renderer->toPng($flat, -1, 128, null))
            ->toThrow(InvalidArgumentException::class, 'flat target width and height must both be provided.');
    });

    it('throws when a palette channel is outside 0-255', function () {
        $palette = DoomPalette::default()->toArray();
        $palette[42] = [300, 0, 0];

        expect(fn () => new FlatRenderer($palette))
            ->toThrow(InvalidArgumentException::class, 'must be an int between 0 and 255');
    });
});
