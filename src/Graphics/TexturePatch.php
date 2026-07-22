<?php

declare(strict_types=1);

namespace Doom\Graphics;

use function is_string;

/**
 * A single patch placement inside a texture.
 */
final class TexturePatch
{
    public function __construct(
        public readonly int $origin_x,
        public readonly int $origin_y,
        public readonly int $patch, // index into the PNAMES table
    ) {}

    /**
     * Resolves this patch index to a patch lump name via PNAMES.
     */
    public function patchName(PatchTable $patchTable): ?string
    {
        $name = $patchTable->get($this->patch);

        return is_string($name) && $name !== ''
            ? $name
            : null;
    }
}
