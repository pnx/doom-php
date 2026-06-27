<?php

declare(strict_types=1);

namespace Doom\Graphics;

use Illuminate\Support\Collection;
use Shufflingpixels\IO\BinaryReader;
use Shufflingpixels\IO\ReadSeekerInterface;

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
     * Reads a patch lump: header, column offset table, then posts for each column.
     */
    public static function read(ReadSeekerInterface $reader): self
    {
        $lump_size = $reader->length();
        
        $br = new BinaryReader($reader);

        $width       = $br->readUInt16LE();
        $height      = $br->readUInt16LE();
        $left_offset = $br->readInt16LE();
        $top_offset  = $br->readInt16LE();

        $col_offsets = Collection::times($width, $br->readInt32LE(...));

        $columns = $col_offsets->map(static function (int $offset) use ($reader, $br, $lump_size) {
            if ($offset < 0 || $offset >= $lump_size) {
                throw new \InvalidArgumentException("Column offset {$offset} is out of lump bounds");
            }
            $reader->seek($offset);

            $posts = [];
            while (($top_delta = $br->readUInt8()) !== 0xFF) {
                $length = $br->readUInt8();
                $br->readUInt8(); // padding byte (ignored)
                $posts[] = ['top_delta' => $top_delta, 'pixels' => $reader->read($length)];
                $br->readUInt8(); // padding byte (ignored)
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
