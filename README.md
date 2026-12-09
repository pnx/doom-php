# doom-php

Small PHP toolkit for reading Doom WAD files and ZIP-based game packages (PK3 and PK4).

## Requirements

- PHP 8.2+
- Composer
- PHP zip extension for PK3, PK4, and ZIP packages

## Install

```bash
composer require pnx/doom-wad-php
```

## ZIP packages

`Package` reads ZIP-based ZDoom and Quake III PK3 packages and Doom 3 PK4 packages. It preserves full paths and returns raw file data; game-specific formats such as PNG images, shaders, and Doom 3 maps are not parsed. Path lookup is case-insensitive, and later duplicate paths take precedence.

```php
use Doom\Package;

$package = Package::open("mod.pk3");
$sprites = $package->sprites()->all(); // PackageEntry objects
$paths = $package->inDirectory("sprites");
$data = $package->readString("sprites/TROOA1.png");
$wad = $package->wad("maps/MAP01.wad"); // Existing WAD API, or null if absent
```

Directory helpers return collections of `PackageEntry` objects, recursively and without parsing file contents. ZDoom helpers are `sprites()`, `flats()`, `textures()`, `patches()`, `graphics()`, `colormaps()`, `hires()`, `sounds()`, `music()`, `voices()`, `voxels()`, and `acs()`. Other common game directories have `maps()`, `models()`, `scripts()`, `materials()`, and `sound()` helpers; `sound()` addresses the singular Quake/Doom 3 directory, while `sounds()` addresses ZDoom’s plural directory. These helpers select paths and do not implement engine-specific resource resolution.

Directory entries are omitted from `entries`; files in nested directories retain their full paths. `read()` returns a seekable reader, while `readString()` returns the uncompressed bytes. Both return null for missing paths. ZIP compression support depends on the installed PHP zip extension and libzip.

## Examples

Check `examples` directory

## Development

### Install dependancies

```bash
composer install
```

### Run tests

```bash
composer test
```

## References

- [Doom source code](https://github.com/id-Software/DOOM)
- [Doom Wiki](https://doomwiki.org)
- [Unofficial Doom specs](https://www.gamers.org/dhs/helpdocs/dmsp1666.html)
- [SLADE 3](https://github.com/sirjuddington/SLADE)
