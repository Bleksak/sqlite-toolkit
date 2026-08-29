#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Point opcache.preload at this file to have the parser compiled and
 * linked once when the server starts rather than once per process.
 *
 * It is worth more than it looks. Preloading lets the optimiser resolve
 * one class's constants while compiling another, which a per-file
 * compile cannot do: a `match` over token kinds becomes a jump table,
 * and the class types on parameters and properties are already bound.
 * On the script benchmark that is about 10% on its own, and about 26%
 * together with the tracing JIT.
 *
 * Only where a process serves more than one thing. Under php-fpm or a
 * worker the cost is paid at start; for a one-shot CLI script it is
 * about 17 ms of startup that nothing gets to amortise.
 *
 *     php -d opcache.preload=tools/preload.php \
 *         -d opcache.jit_buffer_size=256M -d opcache.jit=tracing …
 */

$src = \dirname(__DIR__) . '/src';

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
    $src,
    RecursiveDirectoryIterator::SKIP_DOTS,
));

foreach ($files as $file) {
    // functions.php declares functions rather than a class, and composer
    // requires it again on every request: preloading it would redeclare.
    if (
        !$file->isFile()
        || $file->getExtension() !== 'php'
        || $file->getFilename() === 'functions.php'
    ) {
        continue;
    }

    opcache_compile_file($file->getPathname());
}
