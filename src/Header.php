<?php

declare(strict_types=1);


namespace Doom;

use InvalidArgumentException;
use Shufflingpixels\IO\BinaryReader;
use Shufflingpixels\IO\ReaderInterface;

/**
 * The 12-byte WAD header containing the identification tag, lump count, and directory offset.
 */
class Header
{
    public function __construct(
        public readonly string $identification,
        public readonly int $num_lumps,
        public readonly int $directory_offset,
    ) {
    }

    /**
     * Reads the 12-byte header from the start of a WAD stream.
     */
    public static function read(ReaderInterface $reader): self
    {
        $identification = $reader->read(4);

        if ($identification !== 'IWAD' && $identification !== 'PWAD') {
            throw new InvalidArgumentException("Invalid WAD identification: '{$identification}'");
        }

        $br = new BinaryReader($reader);

        return new self(
            identification: $identification,
            num_lumps: $br->readInt32LE(),
            directory_offset: $br->readInt32LE(),
        );
    }
}
