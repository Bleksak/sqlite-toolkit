#!/usr/bin/env php
<?php

declare(strict_types=1);


require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/workload.php';

use Bleksak\SqliteParser\ApcuAstCache;
use Bleksak\SqliteParser\CachedParser;
use Bleksak\SqliteParser\MemoryAstCache;
use Bleksak\SqliteParser\Parser;
use Bleksak\SqliteParser\ParserInterface;

$shapeCount = max(1, (int) ($argv[1] ?? 50));
$repeats = max(1, (int) ($argv[2] ?? 200));

if (extension_loaded('xdebug') && ini_get('xdebug.mode') !== '') {
    echo "WARNING: xdebug is active; use `just bench-apcu`.\n";
}

$shapes = array_slice(corpus_statements(), 0, $shapeCount);
$parses = count($shapes) * $repeats;

printf("Extensions: apcu %s, igbinary %s\n",
    extension_loaded('apcu')
        ? phpversion('apcu') . (ApcuAstCache::isAvailable() ? '' : ' (loaded but not enabled for CLI)')
        : 'missing',
    extension_loaded('igbinary') ? phpversion('igbinary') : 'missing');
printf("apc.serializer: %s\n", ini_get('apc.serializer') ?: '(default)');
printf("Workload: %d distinct statements x %d repeats = %s parses\n\n",
    count($shapes), $repeats, number_format($parses));

$measure = static function (callable $make) use ($shapes, $repeats): float {
    $best = INF;

    for ($round = 0; $round < 5; $round++) {
        $parser = $make();
        $t0 = microtime(true);

        for ($i = 0; $i < $repeats; $i++) {
            foreach ($shapes as $sql) {
                $parser->parse($sql);
            }
        }

        $best = min($best, (microtime(true) - $t0) * 1000);
    }

    return $best;
};

$rows = [
    'No cache' => static fn(): ParserInterface => new Parser(),
    'MemoryAstCache' => static fn(): ParserInterface => new CachedParser(
        new Parser(),
        new MemoryAstCache(),
    ),
];

if (ApcuAstCache::isAvailable()) {
    $rows['ApcuAstCache'] = static function (): ParserInterface {
        $cache = new ApcuAstCache(prefix: 'bench:' . getmypid());
        $cache->clear();

        return new CachedParser(new Parser(), $cache);
    };
    $rows['Memory in front of APCu'] = static function (): ParserInterface {
        $shared = new ApcuAstCache(prefix: 'bench-chain:' . getmypid());
        $shared->clear();

        return new CachedParser(
            new CachedParser(new Parser(), $shared),
            new MemoryAstCache(),
        );
    };
}

printf("%-28s %10s %12s %10s\n", 'cache', 'total', 'per parse', 'speedup');

$baseline = null;
foreach ($rows as $label => $make) {
    $ms = $measure($make);
    $baseline ??= $ms;

    printf("%-28s %7.1f ms %10.2f us %9.1fx\n",
        $label, $ms, $ms * 1000 / $parses, $baseline / $ms);
}

$statements = explode(";\n", rtrim(build_big_script(10_000), ';'));

$overStatements = static function (callable $make, array $statements): float {
    $best = INF;

    for ($round = 0; $round < 4; $round++) {
        $parser = $make();
        $t0 = microtime(true);

        foreach ($statements as $sql) {
            $parser->parse($sql);
        }

        $best = min($best, (microtime(true) - $t0) * 1000);
    }

    return $best;
};

foreach ([
    'all distinct (what `just bench` parses)' => $statements,
    'the first 1,000 re-issued ten times' => (static function (array $s): array {
        $slice = array_slice($s, 0, 1000);

        return array_merge(...array_fill(0, 10, $slice));
    })($statements),
] as $title => $set) {
    printf("\n%s statements, one parse() each — %s\n", number_format(count($set)), $title);
    printf("%-28s %10s %12s %10s\n", 'cache', 'total', 'per parse', 'speedup');

    $baseline = null;

    foreach ($rows as $label => $make) {
        $ms = $overStatements($make, $set);
        $baseline ??= $ms;

        printf("%-28s %7.1f ms %10.2f us %9.1fx\n",
            $label, $ms, $ms * 1000 / count($set), $baseline / $ms);
    }
}

if (!ApcuAstCache::isAvailable()) {
    echo "\nAPCu rows skipped. It is loaded but off for the command line;\n"
        . "`just bench-apcu` passes -d apc.enable_cli=1, or add it to php.ini.\n";
}

if (!extension_loaded('igbinary')) {
    echo "\nigbinary is not installed. With it, and apc.serializer=igbinary,\n"
        . "APCu entries deserialize faster and take a third of the space:\n"
        . "  pie install igbinary/igbinary:3.2.17RC1\n"
        . "(the plain `pie install igbinary/igbinary` fails — the only\n"
        . "PIE-installable release is an RC, and PIE defaults to stable).\n";
}
