<?php

declare(strict_types=1);

use Doom\Graphics\DoomPalette;
use Doom\Graphics\Patch;
use Doom\Graphics\Sprite;
use Doom\Render\SpriteGifRenderer;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

function sprite_gif_test_skip_if_gd_missing(TestCase $test): void
{
    if (! extension_loaded('gd')) {
        $test->markTestSkipped('GD extension is required for SpriteGifRenderer tests.');
    }
}

function sprite_gif_test_patch(int $colorIndex = 1): Patch
{
    return new Patch(
        width: 1,
        height: 1,
        left_offset: 0,
        top_offset: 0,
        columns: new Collection([
            [
                ['top_delta' => 0, 'pixels' => chr($colorIndex)],
            ],
        ]),
    );
}

function sprite_gif_test_skip_sub_blocks(string $gif, int $offset): int
{
    $length = strlen($gif);

    while (true) {
        if ($offset >= $length) {
            throw new InvalidArgumentException('GIF is truncated while reading sub-blocks.');
        }

        $blockSize = ord($gif[$offset]);
        $offset += 1;

        if ($blockSize === 0) {
            return $offset;
        }

        if ($offset + $blockSize > $length) {
            throw new InvalidArgumentException('GIF is truncated inside a sub-block.');
        }

        $offset += $blockSize;
    }
}

/**
 * @return array{images:int, local_tables:int}
 */
function sprite_gif_test_image_descriptor_stats(string $gif): array
{
    if (strlen($gif) < 13) {
        throw new InvalidArgumentException('GIF is too short.');
    }

    $offset = 13;
    $images = 0;
    $localTables = 0;
    $length = strlen($gif);

    while ($offset < $length) {
        $blockType = ord($gif[$offset]);

        if ($blockType === 0x21) {
            $offset += 2;
            $offset = sprite_gif_test_skip_sub_blocks($gif, $offset);
            continue;
        }

        if ($blockType === 0x2C) {
            if ($offset + 10 > $length) {
                throw new InvalidArgumentException('GIF is truncated before image descriptor.');
            }

            $packed = ord($gif[$offset + 9]);
            $images += 1;
            $offset += 10;

            if (($packed & 0x80) !== 0) {
                $localTables += 1;
                $tableSize = 3 * (1 << (($packed & 0x07) + 1));
                $offset += $tableSize;
            }

            $offset += 1; // LZW minimum code size
            $offset = sprite_gif_test_skip_sub_blocks($gif, $offset);
            continue;
        }

        if ($blockType === 0x3B) {
            break;
        }

        throw new InvalidArgumentException('Unexpected GIF block type.');
    }

    return ['images' => $images, 'local_tables' => $localTables];
}

describe('SpriteGifRenderer', function () {
    it('expands mirrored sprite lumps and orders by rotation then frame', function () {
        $renderer = new SpriteGifRenderer(DoomPalette::default());

        $sprites = [
            new Sprite('TROOB2', 'TROO', 'B', 2, null, null, sprite_gif_test_patch(2)),
            new Sprite('TROOA2A8', 'TROO', 'A', 2, 'A', 8, sprite_gif_test_patch(1)),
            new Sprite('TROOA1', 'TROO', 'A', 1, null, null, sprite_gif_test_patch(1)),
        ];

        $frames = $renderer->orderedFrames($sprites);
        $keys = array_map(
            static fn (array $f): string => sprintf('%d:%s:%d', $f['rotation'], $f['frame'], (int) $f['mirrored']),
            $frames,
        );

        expect($keys)->toBe([
            '1:A:0',
            '2:A:0',
            '2:B:0',
            '8:A:1',
        ]);
    });

    it('renders an animated GIF with 0.5 second delay per frame', function () {
        sprite_gif_test_skip_if_gd_missing($this);

        $renderer = new SpriteGifRenderer(DoomPalette::default());
        $sprites = [
            new Sprite('TROOA1', 'TROO', 'A', 1, null, null, sprite_gif_test_patch(1)),
            new Sprite('TROOB1', 'TROO', 'B', 1, null, null, sprite_gif_test_patch(2)),
        ];

        $gif = $renderer->toGif($sprites, 50);

        expect(substr($gif, 0, 4))->toBe('GIF8');
        expect($gif)->toContain('NETSCAPE2.0');

        $gce = "\x21\xF9\x04\x04\x32\x00\x00\x00";
        expect(substr_count($gif, $gce))->toBe(2);

        $stats = sprite_gif_test_image_descriptor_stats($gif);
        expect($stats['images'])->toBe(2)
            ->and($stats['local_tables'])->toBe(2);
    });

    it('renders mirrored entries as additional frames', function () {
        sprite_gif_test_skip_if_gd_missing($this);

        $renderer = new SpriteGifRenderer(DoomPalette::default());
        $sprites = [
            new Sprite('TROOA2A8', 'TROO', 'A', 2, 'A', 8, sprite_gif_test_patch(1)),
        ];

        $gif = $renderer->toGif($sprites, 50);
        $gce = "\x21\xF9\x04\x04\x32\x00\x00\x00";

        expect(substr_count($gif, $gce))->toBe(2);
    });

    it('renders sprite GIF to fixed dimensions when target size is provided', function () {
        sprite_gif_test_skip_if_gd_missing($this);

        $renderer = new SpriteGifRenderer(DoomPalette::default());
        $sprites = [
            new Sprite('TROOA1', 'TROO', 'A', 1, null, null, sprite_gif_test_patch(1)),
            new Sprite('TROOB1', 'TROO', 'B', 1, null, null, sprite_gif_test_patch(2)),
        ];

        $gif = $renderer->toGif($sprites, 50, 6, 4);
        $info = getimagesizefromstring($gif);

        expect($info)->toBeArray();
        expect($info[0])->toBe(6)
            ->and($info[1])->toBe(4)
            ->and($info[2])->toBe(IMAGETYPE_GIF);
    });

    it('throws when sprites have mixed base names', function () {
        $renderer = new SpriteGifRenderer(DoomPalette::default());

        $sprites = [
            new Sprite('TROOA1', 'TROO', 'A', 1, null, null, sprite_gif_test_patch(1)),
            new Sprite('VILEA1', 'VILE', 'A', 1, null, null, sprite_gif_test_patch(2)),
        ];

        expect(fn () => $renderer->toGif($sprites, 50))
            ->toThrow(InvalidArgumentException::class, 'share one 4-char base name');
    });

    it('throws when only one fixed GIF dimension is provided', function () {
        sprite_gif_test_skip_if_gd_missing($this);

        $renderer = new SpriteGifRenderer(DoomPalette::default());
        $sprites = [
            new Sprite('TROOA1', 'TROO', 'A', 1, null, null, sprite_gif_test_patch(1)),
        ];

        expect(fn () => $renderer->toGif($sprites, 50, 6, null))
            ->toThrow(InvalidArgumentException::class, 'sprite GIF target width and height must both be provided.');
    });
});
