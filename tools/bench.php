#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Performance benchmark for the SQLite parser. Not a PHPUnit test.
 *
 * Usage: php tools/bench.php [rounds]   (default 25)
 *
 * Measures:
 *  1. Per-statement parse time over the full valid test corpus,
 *     grouped by statement kind (first keyword).
 *  2. Throughput and peak memory of parseScript() over a generated
 *     ~10k-statement mixed workload.
 */

require __DIR__ . '/../vendor/autoload.php';

use Bleksak\SqliteParser\Parser;
use Bleksak\SqliteParser\Tests\ParseQueryTest;

if (extension_loaded('xdebug') && ini_get('xdebug.mode') !== '') {
    echo "WARNING: xdebug is active (mode: " . ini_get('xdebug.mode') . "). "
        . "Benchmarks are ~6x slower; use: php -d xdebug.mode=off tools/bench.php\n";
}

$rounds = max(1, (int) ($argv[1] ?? 25));
$parser = new Parser();

// ---------------------------------------------------------------- corpus

$corpus = [];
foreach (ParseQueryTest::validQueries() as [$sql]) {
    $corpus[] = $sql;
}
foreach (ParseQueryTest::expressions() as [$expr]) {
    $corpus[] = "SELECT {$expr} FROM t";
}

// Warmup pass: settle the JIT and allocator before measuring.
foreach ($corpus as $sql) {
    $parser->parseStatement($sql);
}

$timings = []; // kind => list<seconds>
$grand = 0.0;
for ($r = 0; $r < $rounds; $r++) {
    foreach ($corpus as $sql) {
        $kind = stmt_kind($sql);
        $t0 = microtime(true);
        $parser->parseStatement($sql);
        $dt = microtime(true) - $t0;
        $timings[$kind][] = $dt;
        $grand += $dt;
    }
}

printf("Corpus: %d statements x %d rounds (per-statement parseStatement)\n", count($corpus), $rounds);
printf("%-12s %8s %10s %10s %10s %12s\n", 'kind', 'n', 'mean(us)', 'p50(us)', 'p99(us)', 'stmt/s');
$overall = array_merge(...array_values($timings));
ksort($timings);
foreach ($timings as $kind => $xs) {
    [$n, $mean, $p50, $p99, $rate] = report_stats($xs);
    printf("%-12s %8d %10.1f %10.1f %10.1f %12.0f\n", $kind, $n, $mean, $p50, $p99, $rate);
}
[$n, $mean, $p50, $p99, $rate] = report_stats($overall);
printf("%-12s %8d %10.1f %10.1f %10.1f %12.0f\n", 'ALL', $n, $mean, $p50, $p99, $rate);
printf("Total corpus time: %.3fs\n\n", $grand);

// ------------------------------------------------------- big script

$big = build_big_script(10_000);

// Warmup.
$parser->parseScript($big);

$best = INF;
$sum = 0.0;
for ($r = 0; $r < $rounds; $r++) {
    $t0 = microtime(true);
    $parser->parseScript($big);
    $dt = microtime(true) - $t0;
    $best = min($best, $dt);
    $sum += $dt;
}
$avg = $sum / $rounds;
$bytes = strlen($big);

// Memory: keep three result arrays alive so the delta is not masked by
// allocator reuse of the freed ASTs from the timing rounds.
memory_reset_peak_usage();
$m0 = memory_get_usage();
$keep1 = $parser->parseScript($big);
$keep2 = $parser->parseScript($big);
$keep3 = $parser->parseScript($big);
$perRun = (memory_get_usage() - $m0) / 3;
$peak = memory_get_peak_usage() - $m0;
unset($keep1, $keep2, $keep3);

printf(
    "Script: 10000 statements (%.1f KB) via parseScript, %d rounds\n",
    $bytes / 1024,
    $rounds,
);
printf(
    "  avg %6.0f ms | best %6.0f ms | %.0f stmt/s | %.0f KB/s\n",
    $avg * 1000,
    $best * 1000,
    10_000 / $avg,
    ($bytes / 1024) / $avg,
);
printf(
    "  peak memory %.1f MB | retained ASTs per run %.1f MB\n",
    $peak / 1_048_576,
    $perRun / 1_048_576,
);

/**
 * Classifies a statement by its first keyword, skipping a leading BOM,
 * whitespace, and comments.
 *
 * @return string
 */
function stmt_kind(string $sql): string
{
    if (preg_match('/(?:\A\x{FEFF})?(?:\s|\/\*.*?\*\/|--[^\n]*)*([A-Za-z]+)/su', $sql, $m)) {
        return strtoupper($m[1]);
    }

    return 'OTHER';
}

/**
 * @param list<float> $xs
 *
 * @return array{0: int, 1: float, 2: float, 3: float, 4: float}
 */
function report_stats(array $xs): array
{
    sort($xs);
    $n = count($xs);
    $mean = array_sum($xs) / $n;

    return [
        $n,
        $mean * 1e6,
        $xs[(int) floor(($n - 1) / 2)] * 1e6,
        $xs[(int) floor(0.99 * ($n - 1))] * 1e6,
        1 / $mean,
    ];
}

/**
 * Builds a mixed DDL/DML/SELECT workload of $count statements, cycling
 * through five representative shapes (table, upsert, windowed CTE query,
 * conditional update, semi-join delete).
 *
 * @return string
 */
function build_big_script(int $count): string
{
    $t = [];
    for ($i = 0; $i < $count; $i++) {
        switch ($i % 5) {
            case 0:
                $t[] = "CREATE TABLE t{$i} (id INTEGER PRIMARY KEY, a TEXT NOT NULL DEFAULT '', b REAL, c TEXT CHECK (c IN ('x', 'y')), UNIQUE (a, b))";
                break;
            case 1:
                $t[] = "INSERT INTO t{$i} (a, b) VALUES ('x', 1.5), ('y', 2.5), ('z', 3.5) ON CONFLICT (a) DO UPDATE SET b = excluded.b * 2 RETURNING id, a";
                break;
            case 2:
                $t[] = "WITH r AS (SELECT id, a, sum(b) OVER (PARTITION BY a ORDER BY id ROWS BETWEEN 1 PRECEDING AND CURRENT ROW) AS sb FROM t{$i}) SELECT r.a, max(r.sb) FROM r WHERE r.a IN ('x', 'y') GROUP BY r.a HAVING max(r.sb) > 0 ORDER BY 2 DESC LIMIT 10";
                break;
            case 3:
                $t[] = "UPDATE t{$i} SET a = CASE WHEN a = 'x' THEN 'y' ELSE a END, b = b + 1 WHERE b > (SELECT min(b) FROM t{$i}) RETURNING id";
                break;
            default:
                $t[] = "DELETE FROM t{$i} WHERE a NOT IN (SELECT a FROM t{$i} GROUP BY a HAVING count(*) > 1)";
        }
    }

    return implode(";\n", $t) . ';';
}
