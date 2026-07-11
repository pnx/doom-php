<?php

declare(strict_types=1);

use Doom\Graphics\DoomPalette;
use Doom\Graphics\Palette;

describe('Palette', function () {
    it('creates a palette from 768 raw bytes', function () {
        $bytes = str_repeat("\x01\x02\x03", Palette::COLORS);

        $palette = Palette::fromBytes($bytes);

        expect($palette->toArray())->toHaveCount(Palette::COLORS);
        expect($palette->colorAt(0))->toBe([1, 2, 3]);
        expect($palette->colorAt(255))->toBe([1, 2, 3]);
    });

    it('throws when palette bytes length is invalid', function () {
        expect(fn () => Palette::fromBytes(str_repeat("\x00", Palette::PALETTE_BYTES - 1)))
            ->toThrow(InvalidArgumentException::class, 'Palette bytes must contain exactly 768 bytes.');
    });

    it('throws when color count is not 256', function () {
        expect(fn () => new Palette(array_fill(0, 255, [0, 0, 0])))
            ->toThrow(InvalidArgumentException::class, 'Palette must contain exactly 256 colors.');
    });

    it('throws when a channel is outside range 0..255', function () {
        $colors = array_fill(0, Palette::COLORS, [0, 0, 0]);
        $colors[42] = [300, 0, 0];

        expect(fn () => new Palette($colors))
            ->toThrow(InvalidArgumentException::class, 'must be an int between 0 and 255');
    });

    it('supports array access for reading by index', function () {
        $palette = new Palette(array_fill(0, Palette::COLORS, [7, 8, 9]));

        expect(isset($palette[0]))->toBeTrue();
        expect($palette[0])->toBe([7, 8, 9]);
    });

    it('throws when array access uses a non-integer index', function () {
        $palette = new Palette(array_fill(0, Palette::COLORS, [7, 8, 9]));

        expect(fn () => $palette['0'])
            ->toThrow(InvalidArgumentException::class, 'Palette index must be an integer.');
    });

    it('throws when trying to mutate by array access set', function () {
        $palette = new Palette(array_fill(0, Palette::COLORS, [0, 0, 0]));

        expect(function () use ($palette): void {
            $palette[0] = [1, 2, 3];
        })
            ->toThrow(LogicException::class, 'Palette is immutable and does not support mutation.');
    });

    it('throws when trying to mutate by array access unset', function () {
        $palette = new Palette(array_fill(0, Palette::COLORS, [0, 0, 0]));

        expect(function () use ($palette): void {
            unset($palette[0]);
        })
            ->toThrow(LogicException::class, 'Palette is immutable and does not support mutation.');
    });
});

describe('DoomPalette', function () {
    it('returns a Palette instance with 256 colors', function () {
        $palette = DoomPalette::default();

        expect($palette)->toBeInstanceOf(Palette::class);
        expect($palette->toArray())->toHaveCount(Palette::COLORS);
    });

    it('returns the same cached default palette instance', function () {
        expect(DoomPalette::default())->toBe(DoomPalette::default());
    });
});
