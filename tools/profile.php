#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Profiling workload for the SQLite parser. Not a test — run it through
 * `just profile [workload] [rounds]`, which runs it twice: once under
 * the xdebug profiler and once without, then prints the report.
 *
 * The second run is the point. xdebug charges every function call a
 * fixed overhead, which inflates call-heavy code and flatters code that
 * does its work in few, long calls — it once had this project convinced
 * the lexer was 58% of parse time when it is a quarter of it. Timing
 * the same workload both ways tells the report how much of what it is
 * looking at is the profiler, so it can take that back out.
 *
 * The workload is the benchmark's, so that what the profiler blames is
 * what `just bench` measures: a script of N statements, or "corpus" for
 * the short single statements of the test corpus, which is the other
 * shape a caller has and where per-statement setup shows up.
 */

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/workload.php';

use Bleksak\SqliteParser\Lexer\Lexer;
use Bleksak\SqliteParser\Parser;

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

// Warm up: settle the JIT and the allocator before anything is charged.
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

// Lexing alone, timed the same way as the whole parse, and the token
// count while we are here. Both only in the clean run: under the
// profiler the timing would be as distorted as everything else, and an
// extra lexer-only pass would be charged to the lexer's share of a
// profile that is meant to be of parsing.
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

// Merged, so the profiled run and the clean one each add their half.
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
