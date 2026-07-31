<?php

declare(strict_types=1);

use Doom\Render\FixedDimensionScaler;
use PHPUnit\Framework\TestCase;

function fixed_dimension_scaler_test_skip_if_gd_missing(TestCase $test): void
{
    if (! extension_loaded('gd')) {
        $test->markTestSkipped('GD extension is required for FixedDimensionScaler tests.');
    }
}

function fixed_dimension_scaler_test_fixture_image(): GdImage
{
    $image = imagecreatetruecolor(2, 1);

    if ($image === false) {
        throw new RuntimeException('Unable to create fixture GD image.');
    }

    imagesetpixel($image, 0, 0, (255 << 16));
    imagesetpixel($image, 1, 0, 255);

    return $image;
}

/**
 * @return array{0: int, 1: int, 2: int}
 */
function fixed_dimension_scaler_test_rgb_at(GdImage $image, int $x, int $y): array
{
    $value = imagecolorat($image, $x, $y);

    return [
        ($value >> 16) & 0xFF,
        ($value >> 8) & 0xFF,
        $value & 0xFF,
    ];
}

describe('FixedDimensionScaler', function () {
    it('uses nearest-neighbor pixel replication when scaling to target dimensions', function () {
        fixed_dimension_scaler_test_skip_if_gd_missing($this);

        $source = fixed_dimension_scaler_test_fixture_image();
        $scaled = FixedDimensionScaler::scale($source, 4, 2, 'fixture');

        expect(imagesx($scaled))->toBe(4)
            ->and(imagesy($scaled))->toBe(2)
            ->and(fixed_dimension_scaler_test_rgb_at($scaled, 0, 0))->toBe([255, 0, 0])
            ->and(fixed_dimension_scaler_test_rgb_at($scaled, 1, 0))->toBe([255, 0, 0])
            ->and(fixed_dimension_scaler_test_rgb_at($scaled, 2, 0))->toBe([0, 0, 255])
            ->and(fixed_dimension_scaler_test_rgb_at($scaled, 3, 0))->toBe([0, 0, 255])
            ->and(fixed_dimension_scaler_test_rgb_at($scaled, 0, 1))->toBe([255, 0, 0])
            ->and(fixed_dimension_scaler_test_rgb_at($scaled, 2, 1))->toBe([0, 0, 255]);
    });

    it('returns the original image when no target dimensions are provided', function () {
        fixed_dimension_scaler_test_skip_if_gd_missing($this);

        $source = fixed_dimension_scaler_test_fixture_image();
        $scaled = FixedDimensionScaler::scale($source, null, null, 'fixture');

        expect($scaled)->toBe($source);
    });

    it('throws when only one target dimension is provided', function () {
        fixed_dimension_scaler_test_skip_if_gd_missing($this);

        $source = fixed_dimension_scaler_test_fixture_image();

        expect(fn () => FixedDimensionScaler::scale($source, 4, null, 'fixture'))
            ->toThrow(InvalidArgumentException::class, 'fixture target width and height must both be provided.');
    });

    it('throws when target dimensions are non-positive', function () {
        fixed_dimension_scaler_test_skip_if_gd_missing($this);

        $source = fixed_dimension_scaler_test_fixture_image();

        expect(fn () => FixedDimensionScaler::scale($source, 0, 2, 'fixture'))
            ->toThrow(InvalidArgumentException::class, 'fixture target width and height must be greater than zero.');
    });
});
