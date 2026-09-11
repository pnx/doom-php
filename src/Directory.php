<?php

declare(strict_types=1);


namespace Doom;

use Illuminate\Support\Collection;
use Shufflingpixels\IO\BinaryReader;
use Shufflingpixels\IO\ReaderInterface;

/**
 * The WAD lump directory — a typed Collection of ArchiveEntry instances.
 *
 * @extends Collection<int, ArchiveEntry>
 */
class Directory extends Collection
{
    /**
     * Find the first entry by name. Returns null if lump is missing.
     */
    public function byName(string $name) : ?ArchiveEntry
    {
        return $this->firstWhere('name', $name);
    }

    /**
     * Returns entries positioned between two named namespace marker lumps (markers excluded).
     */
    public function between(string $start, string $end): static
    {
        $inside = false;

        return $this->filter(static function (ArchiveEntry $entry) use ($start, $end, &$inside) {
            if ($entry->isMarker()) {
                if ($entry->name === $start) { $inside = true;  return false; }
                if ($entry->name === $end)   { $inside = false; return false; }
            }
            return $inside;
        })->values();
    }

    /**
     * Returns entries inside one or more namespace marker blocks.
     */
    public function betweenNamespace(ArchiveNamespace $namespace): static
    {
        $depth = 0;
        $start_markers = [];
        $end_markers = [];

        foreach ($namespace->names() as $name) {
            $start_markers["{$name}_START"] = true;
            $end_markers["{$name}_END"] = true;
        }

        return $this->filter(static function (ArchiveEntry $entry) use (&$depth, $start_markers, $end_markers) {
            if ($entry->isMarker()) {
                if (isset($start_markers[$entry->name])) {
                    $depth++;

                    return false;
                }

                if (isset($end_markers[$entry->name])) {
                    if ($depth > 0) {
                        $depth--;
                    }

                    return false;
                }
            }

            return $depth > 0;
        })->values();
    }

    /**
     * Reads num_lumps directory entries from the reader's current position.
     */
    public static function read(ReaderInterface $reader, int $num_lumps): self
    {
        $br = new BinaryReader($reader);

        return static::times($num_lumps,
            static fn () => ArchiveEntry::read($br));
    }
}
