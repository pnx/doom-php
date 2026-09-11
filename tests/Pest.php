<?php

use PHPUnit\Framework\TestCase;

/**
 * Functions
 */
function test_skip_if_gd_missing(TestCase $test): void
{
    if (! extension_loaded('gd')) {
        $test->markTestSkipped('GD extension is required for render tests.');
    }
}
