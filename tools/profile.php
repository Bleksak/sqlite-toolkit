#!/usr/bin/env php
<?php

declare(strict_types=1);


require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/workload.php';

use Bleksak\SqliteToolkit\Lexer\Lexer;
use Bleksak\SqliteToolkit\Parser;

$workload = (string) ($argv[1] ?? '2000');
$rounds = max(1, (int) ($argv[2] ?? 3));
$profiling = extension_loaded('xdebug')
    && str_contains((string) ini_get('xdebug.mode'), 'profile');

$inputs = $workload === 'corpus'
    ? corpus_statements()
    : [build_big_script(max(1, (int) $workload))];

$statements = $workload === 'corpus'
    ? count($inputs)
    : max(1, (int) $workload);

$parser = new Parser();

foreach ($inputs as $sql) {
    $parser->parse($sql);
}

$t0 = microtime(true);
for ($r = 0; $r < $rounds; $r++) {
    foreach ($inputs as $sql) {
        $parser->parse($sql);
    }
}
$wallMs = (microtime(true) - $t0) * 1000;

$lexMs = 0.0;
$tokens = 0;

if (!$profiling) {
    $t0 = microtime(true);

    for ($r = 0; $r < $rounds; $r++) {
        foreach ($inputs as $sql) {
            foreach (new Lexer($sql)->tokenChunks() as $chunk) {
                $tokens += count($chunk);
            }
        }
    }

    $lexMs = (microtime(true) - $t0) * 1000;
    $tokens = intdiv($tokens, $rounds);
}

$dir = dirname(__DIR__) . '/.profile';
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

$meta = is_file($dir . '/meta.json')
    ? (array) json_decode((string) file_get_contents($dir . '/meta.json'), true)
    : [];

$meta['workload'] = $workload === 'corpus'
    ? 'test corpus, one statement per parse'
    : "script of {$statements} statements";
$meta['rounds'] = $rounds;
$meta['statements'] = $statements * $rounds;
$meta[$profiling ? 'profiledMs' : 'cleanMs'] = round($wallMs, 1);

if (!$profiling) {
    $meta['tokens'] = $tokens * $rounds;
    $meta['lexMs'] = round($lexMs, 1);
}

file_put_contents($dir . '/meta.json', json_encode($meta));

printf(
    "%-10s %d rounds of %s: %.0f ms\n",
    $profiling ? 'Profiled' : 'Clean',
    $rounds,
    $meta['workload'],
    $wallMs,
);
