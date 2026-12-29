<?php

/**
 * Test bootstrap: loads a Teme site's autoloader, then Junction's own
 * classes, so the kit's tests and the plain unit tests both find them.
 *
 * The site is found through TEME_PATH, or as the one this folder sits in
 * (<site>/workshop/plugins/junction).
 *
 * @package   KraftySprouts\Junction
 * @author    Krafty Sprouts Media, LLC
 * @copyright 2026 Krafty Sprouts Media, LLC
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare(strict_types=1);
use Composer\Autoload\ClassLoader;

$teme = getenv('TEME_PATH') ?: dirname(__DIR__, 4);

if (! is_file($teme.'/vendor/autoload.php')) {
    fwrite(STDERR, "Junction's tests need a Teme checkout: set TEME_PATH to its folder.\n");
    exit(1);
}

/** @var ClassLoader $loader */
$loader = require $teme.'/vendor/autoload.php';
$loader->addPsr4('KraftySprouts\\Junction\\', dirname(__DIR__).'/src/');
$loader->addPsr4('KraftySprouts\\Junction\\Tests\\', __DIR__.'/');

/**
 * The folder holding Junction's teme-plugin.json, for the kit's plugin().
 *
 * @since 1.0.0
 */
function junctionFolder(): string
{
    return dirname(__DIR__);
}
