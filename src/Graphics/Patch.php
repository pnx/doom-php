<?php

declare(strict_types=1);

namespace Doom\Graphics;

use Illuminate\Support\Collection;
use Shufflingpixels\IO\BinaryReader;

/**
 * A Doom patch lump — column-major graphics stored as vertical runs of palette indices.
 *
 * @property Collection<int, array{top_delta: int, pixels: string}[]> $columns
 */
class Patch
{
    public function __construct(
        public readonly int $width,
        public readonly int $height,
        public readonly int $left_offset,
        public readonly int $top_offset,
        public readonly Collection $columns,
    ) {}

    /**
     * Reads a patch from the reader's current position.
     */
    public static function read(BinaryReader $reader): self
    {
        $start       = $reader->tell();
        $width       = $reader->readUInt16LE();
        $height      = $reader->readUInt16LE();
        $left_offset = $reader->readInt16LE();
        $top_offset  = $reader->readInt16LE();

        $col_offsets = Collection::times($width, $reader->readInt32LE(...));

        $lump_size = $reader->length();

        $columns = $col_offsets->map(static function (int $offset) use ($reader, $start, $lump_size) {
            $abs = $start + $offset;
            if ($abs < 0 || $abs >= $lump_size) {
                throw new \InvalidArgumentException("Column offset {$offset} is out of lump bounds");
            }
            $reader->seek($abs);

            $posts = [];
            while (($top_delta = $reader->readUInt8()) !== 0xFF) {
                $length = $reader->readUInt8();
                $reader->readUInt8(); // padding byte (ignored)
                $posts[] = ['top_delta' => $top_delta, 'pixels' => $reader->read($length)];
                $reader->readUInt8(); // padding byte (ignored)
            }

            return $posts;
        });

        return new self(
            width: $width,
            height: $height,
            left_offset: $left_offset,
            top_offset: $top_offset,
            columns: $columns,
        );
    }
}
