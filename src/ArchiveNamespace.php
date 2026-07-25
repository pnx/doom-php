<?php

declare(strict_types=1);

namespace Doom;

enum ArchiveNamespace
{
    case FLAT;
    case SPRITES;
    case PATCHES;

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return match ($this) {
            self::FLAT => ['F', 'FF'],
            self::SPRITES => ['S', 'SS'],
            self::PATCHES => ['P', 'PP'],
        };
    }
}
