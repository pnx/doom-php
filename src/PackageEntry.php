<?php

declare(strict_types=1);

namespace Doom;

/** A file in a PK3, PK4, or ZIP package. */
class PackageEntry
{
    public function __construct(
        public readonly string $path,
        public readonly int $size,
        public readonly int $index,
    ) {}
}
