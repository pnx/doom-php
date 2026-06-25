<?php

use Doom\Archive;
use Shufflingpixels\IO\File;
use Shufflingpixels\IO\FileMode;

require_once 'vendor/autoload.php';

$file = File::open('tests/data/test.wad', FileMode::READ);
$wad = Archive::open($file);

foreach ($wad->directory as $entry) {
    printf("%s\n", $entry->name);
}
