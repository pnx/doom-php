<?php

use Doom\Package;

beforeEach(function () {
    if (!class_exists(ZipArchive::class)) {
        $this->markTestSkipped('PHP zip extension is not installed');
    }
    $this->packagePath = tempnam(sys_get_temp_dir(), 'doom-package-');
    $zip = new ZipArchive();
    $zip->open($this->packagePath, ZipArchive::OVERWRITE);
    $zip->addEmptyDir('sprites');
    $zip->addFromString('sprites/TROOA1.png', 'image bytes');
    $zip->addFromString('sprites/nested/other.png', 'nested');
    $zip->addFromString('scripts/test.shader', 'shader');
    $zip->addFromString('maps/MAP01.wad', file_get_contents(__DIR__ . '/../data/test.wad'));
    foreach (['flats', 'textures', 'patches', 'graphics', 'colormaps', 'hires', 'sounds', 'music', 'voices', 'voxels', 'acs', 'models', 'materials', 'sound'] as $directory) {
        $zip->addFromString($directory . '/nested/item.dat', $directory);
    }
    $zip->addFromString('empty.txt', '');
    $zip->addFromString('SCRIPTS/TEST.shader', 'replacement');
    $zip->close();
});

afterEach(function () {
    if (isset($this->packagePath)) {
        unlink($this->packagePath);
    }
});

it('reads package files by path and lists directories recursively', function () {
    $package = Package::open($this->packagePath);

    expect($package->entries)->toHaveCount(20)
        ->and($package->readString('SPRITES/trooa1.PNG'))->toBe('image bytes')
        ->and($package->readString('empty.txt'))->toBe('')
        ->and($package->readString('missing'))->toBeNull()
        ->and($package->inDirectory('SPRITES')->pluck('path')->all())->toBe([
            'sprites/TROOA1.png', 'sprites/nested/other.png',
        ])
        ->and($package->read('scripts/test.shader')->read(11))->toBe('replacement');
});

it('opens embedded WADs using the existing archive API', function () {
    $package = Package::open($this->packagePath);
    expect($package->wad('missing.wad'))->toBeNull();
    expect($package->wad('maps/map01.wad')->directory)->not->toBeEmpty();
});

it('rejects invalid archives', function () {
    expect(fn () => Package::open($this->packagePath . '-missing'))->toThrow(RuntimeException::class);
});


it('provides helpers for resource directories', function () {
    $package = Package::open($this->packagePath);

    expect($package->sprites()->pluck('path')->all())->toBe([
        'sprites/TROOA1.png', 'sprites/nested/other.png',
    ]);
    foreach (['flats', 'textures', 'patches', 'graphics', 'colormaps', 'hires', 'sounds', 'music', 'voices', 'voxels', 'acs', 'models', 'materials', 'sound'] as $directory) {
        expect($package->{$directory}()->pluck('path')->all())->toBe([$directory . '/nested/item.dat']);
    }
    expect($package->maps()->pluck('path')->all())->toBe(['maps/MAP01.wad'])
        ->and($package->scripts()->pluck('path')->all())->toBe(['scripts/test.shader', 'SCRIPTS/TEST.shader']);
});
