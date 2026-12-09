<?php

declare(strict_types=1);

namespace Doom;

use Illuminate\Support\Collection;
use RuntimeException;
use Shufflingpixels\IO\Buffer;
use Shufflingpixels\IO\ReadSeekerInterface;
use ZipArchive;

/** A path-based ZIP package, as used by ZDoom, Quake III, and Doom 3. */
class Package
{
    /** @param Collection<int, PackageEntry> $entries */
    private function __construct(
        private readonly ZipArchive $zip,
        public readonly Collection $entries,
    ) {}

    /** Open a ZIP, PK3, or PK4 file. Requires the PHP zip extension. */
    public static function open(string $path): self
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is required to open packages');
        }

        $zip = new ZipArchive();
        $result = $zip->open($path, ZipArchive::RDONLY);
        if ($result !== true) {
            throw new RuntimeException("Unable to open ZIP package: {$path} (error {$result})");
        }

        $entries = new Collection();
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                $zip->close();
                throw new RuntimeException("Unable to read ZIP entry {$i}");
            }
            if (!str_ends_with($stat['name'], '/')) {
                $entries->push(new PackageEntry($stat['name'], $stat['size'], $i));
            }
        }

        return new self($zip, $entries);
    }

    /** Find a file by its full path, ignoring case. Later entries take precedence. */
    public function entry(string $path): ?PackageEntry
    {
        return $this->entries->last(static fn (PackageEntry $entry) => strcasecmp($entry->path, $path) === 0);
    }

    /** Return files under a directory, including files in its subdirectories. */
    public function inDirectory(string $directory): Collection
    {
        $prefix = rtrim($directory, '/') . '/';
        return $this->entries->filter(static fn (PackageEntry $entry) =>
            strncasecmp($entry->path, $prefix, strlen($prefix)) === 0
        )->values();
    }

    // Directory helpers return package entries, including files in nested directories.

    /** @return Collection<int, PackageEntry> */
    public function sprites(): Collection
    {
        return $this->inDirectory('sprites');
    }

    /** @return Collection<int, PackageEntry> */
    public function flats(): Collection
    {
        return $this->inDirectory('flats');
    }

    /** @return Collection<int, PackageEntry> */
    public function textures(): Collection
    {
        return $this->inDirectory('textures');
    }

    /** @return Collection<int, PackageEntry> */
    public function patches(): Collection
    {
        return $this->inDirectory('patches');
    }

    /** @return Collection<int, PackageEntry> */
    public function graphics(): Collection
    {
        return $this->inDirectory('graphics');
    }

    /** @return Collection<int, PackageEntry> */
    public function colormaps(): Collection
    {
        return $this->inDirectory('colormaps');
    }

    /** @return Collection<int, PackageEntry> */
    public function hires(): Collection
    {
        return $this->inDirectory('hires');
    }

    /** @return Collection<int, PackageEntry> */
    public function sounds(): Collection
    {
        return $this->inDirectory('sounds');
    }

    /** @return Collection<int, PackageEntry> */
    public function music(): Collection
    {
        return $this->inDirectory('music');
    }

    /** @return Collection<int, PackageEntry> */
    public function voices(): Collection
    {
        return $this->inDirectory('voices');
    }

    /** @return Collection<int, PackageEntry> */
    public function voxels(): Collection
    {
        return $this->inDirectory('voxels');
    }

    /** @return Collection<int, PackageEntry> */
    public function acs(): Collection
    {
        return $this->inDirectory('acs');
    }

    /** @return Collection<int, PackageEntry> */
    public function maps(): Collection
    {
        return $this->inDirectory('maps');
    }

    /** @return Collection<int, PackageEntry> */
    public function models(): Collection
    {
        return $this->inDirectory('models');
    }

    /** @return Collection<int, PackageEntry> */
    public function scripts(): Collection
    {
        return $this->inDirectory('scripts');
    }

    /** @return Collection<int, PackageEntry> */
    public function materials(): Collection
    {
        return $this->inDirectory('materials');
    }

    /** @return Collection<int, PackageEntry> */
    public function sound(): Collection
    {
        return $this->inDirectory('sound');
    }

    /** Read a file by its full path; returns null if it is absent. */
    public function readString(string $path): ?string
    {
        $entry = $this->entry($path);
        if ($entry === null) {
            return null;
        }
        $data = $this->zip->getFromIndex($entry->index);
        if ($data === false) {
            throw new RuntimeException("Unable to read ZIP entry: {$entry->path}");
        }
        return $data;
    }

    public function read(string $path): ?ReadSeekerInterface
    {
        $data = $this->readString($path);
        return $data === null ? null : new Buffer($data);
    }

    /** Open an embedded WAD using the existing WAD archive API. */
    public function wad(string $path): ?Archive
    {
        $reader = $this->read($path);
        return $reader === null ? null : Archive::read($reader);
    }
}
