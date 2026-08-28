#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Report on the newest xdebug cachegrind profile.
 * Usage: php tools/profile_agg.php [dir] [rows]
 *
 * Reads xdebug 3.x numeric-ID cachegrind, gzipped or plain.
 *
 * xdebug charges a fixed price per function call, so its times
 * over-report whatever makes many small calls. The report does not try
 * to subtract that per method — the state machine's work IS its many
 * small calls, so a flat subtraction deletes the work along with the
 * overhead, and once claimed the lexer was 86% of a parse the clean
 * timings put at 25%. What it does instead:
 *
 * * The phase split at the top is measured with the profiler off, by
 *   timing lexing alone against the whole parse. It is the trustworthy
 *   number and it is the one to reason about.
 * * Each row carries how much of its measured time is call price at the
 *   run's average — the "profiler" column. Near 100% means the row is
 *   mostly an artefact of being called a lot; near 0% means the time is
 *   work. Compare rows with similar profiler shares, not across them.
 * * Call counts are exact. They are the most useful thing here: a
 *   method called twice per token is worth looking at whatever the
 *   times say.
 *
 * Compare commits with `just bench`, never with this. It is for finding
 * what to look at, not for telling whether a change worked.
 */

$dir = rtrim($argv[1] ?? __DIR__ . '/../.profile', '/');
$maxRows = (int) ($argv[2] ?? 30);

$files = array_merge(
    glob($dir . '/cachegrind.out.*') ?: [],
    glob($dir . '/xdebug_*.xd*') ?: [],
);

if ($files === []) {
    echo "No profile found in {$dir}.\nRun: just profile [rounds]\n";

    exit(1);
}

usort(
    $files,
    static fn(string $a, string $b): int => filemtime($a) <=> filemtime($b),
);
$file = $files[count($files) - 1];

$handle = str_ends_with($file, '.gz') ? gzopen($file, 'r') : fopen($file, 'r');
if ($handle === false) {
    echo "Cannot open {$file}\n";

    exit(1);
}

// ------------------------------------------------------------ parse

$fileNames = [];
$funcNames = [];
$selfUnits = [];   // "fl|fn" => line-time units charged to the method itself
$calls = [];       // "fl|fn" => times the method was entered
$currentFile = null;
$currentFunc = null;
$calleeFile = null;
$calleeFunc = null;

while (($line = fgets($handle)) !== false) {
    if (str_starts_with($line, 'fl=') || str_starts_with($line, 'fn=')) {
        $isFile = $line[1] === 'l';
        $match = [];

        if (preg_match('/^(?:fl|fn)=\((\d+)\)(?: (.*))?$/D', rtrim($line), $match) !== 1) {
            continue;
        }

        $id = $match[1];
        $name = $match[2] ?? '';

        if ($isFile) {
            if ($name !== '') {
                $fileNames[$id] = $name;
            }
            $currentFile = $id;
        } else {
            if ($name !== '') {
                $funcNames[$id] = $name;
            }
            $currentFunc = $id;
        }

        continue;
    }

    if (str_starts_with($line, 'cfl=')) {
        $calleeFile = trim(substr($line, 4), " \n()");

        continue;
    }

    if (str_starts_with($line, 'cfn=')) {
        $calleeFunc = trim(substr($line, 4), " \n()");

        continue;
    }

    if (str_starts_with($line, 'calls=')) {
        if ($calleeFile !== null && $calleeFunc !== null) {
            $key = $calleeFile . '|' . $calleeFunc;
            $calls[$key] = ($calls[$key] ?? 0) + (int) substr($line, 6, 20);
        }

        continue;
    }

    $parts = preg_split('/\s+/', rtrim($line)) ?: [];
    if ($parts[0] !== '' && ctype_digit($parts[0]) && $currentFile !== null) {
        $key = $currentFile . '|' . $currentFunc;
        $selfUnits[$key] = ($selfUnits[$key] ?? 0) + (int) $parts[0];
    }
}

fclose($handle);

$grandUnits = array_sum($selfUnits);
if ($grandUnits === 0) {
    echo "Profile is empty; was xdebug in profile mode?\n";

    exit(1);
}

// ------------------------------------------------------------- meta

$meta = is_file($dir . '/meta.json')
    ? (array) json_decode((string) file_get_contents($dir . '/meta.json'), true)
    : [];

$profiledMs = (float) ($meta['profiledMs'] ?? 0.0);
$cleanMs = (float) ($meta['cleanMs'] ?? 0.0);
$lexMs = (float) ($meta['lexMs'] ?? 0.0);
$tokens = (int) ($meta['tokens'] ?? 0);
$statements = (int) ($meta['statements'] ?? 0) * (int) ($meta['rounds'] ?? 0);
$totalCalls = array_sum($calls);

// --------------------------------------------------------- the rows

$root = dirname(__DIR__) . '/';

/** Which part of the parser a method belongs to. */
function layerOf(string $path): string
{
    return match (true) {
        str_starts_with($path, 'src/Lexer/') => 'Lexer',
        str_starts_with($path, 'src/Ast/') => 'AST',
        str_starts_with($path, 'src/QueryBuilder/') => 'Query builder',
        str_starts_with($path, 'src/') => 'State machine',
        $path === 'php:internal' => 'PHP internals',
        default => 'Other',
    };
}

$rows = [];
foreach ($selfUnits as $key => $units) {
    [$fileId, $funcId] = explode('|', $key, 2);
    $path = str_replace($root, '', $fileNames[$fileId] ?? $fileId);

    $rows[] = [
        'name' => $funcNames[$funcId] ?? $funcId,
        'path' => $path,
        'layer' => layerOf($path),
        'rawMs' => $units / $grandUnits * $profiledMs,
        'calls' => $calls[$key] ?? 0,
    ];
}

// What one call costs the profiler on average over this run. Used only
// to say how much of a row is likely to be that, never to rewrite it.
$callPriceMs = $profiledMs > 0 && $cleanMs > 0 && $totalCalls > 0
    ? ($profiledMs - $cleanMs) / $totalCalls
    : 0.0;

usort($rows, static fn(array $a, array $b): int => $b['rawMs'] <=> $a['rawMs']);

$rawTotal = array_sum(array_column($rows, 'rawMs'));

// ----------------------------------------------------------- report

printf("Profile   %s\n", str_replace($root, '', $file));
printf(
    "Workload  %s — %s statements, %s tokens, %d rounds\n",
    (string) ($meta['workload'] ?? 'unknown'),
    number_format($statements),
    number_format($tokens),
    (int) ($meta['rounds'] ?? 0),
);

if ($callPriceMs > 0.0) {
    printf(
        "Profiler  %.0f ms profiled vs %.0f ms clean — %.1fx over %s calls,"
            . " %.2f us each\n",
        $profiledMs,
        $cleanMs,
        $profiledMs / $cleanMs,
        number_format($totalCalls),
        $callPriceMs * 1000,
    );
} else {
    echo "Profiler  no clean run recorded — times below are raw xdebug and\n"
        . "          over-report small, frequently called methods.\n"
        . "          Run `just profile`, not this script alone.\n";
}

// The one measurement here that needs no qualifying: both halves timed
// with the profiler off.
if ($lexMs > 0.0 && $cleanMs > 0.0) {
    $parseMs = $cleanMs - $lexMs;

    echo "\n=== WHERE THE TIME GOES (measured with the profiler off) ===\n";
    printf(
        "%-16s %8.0f ms %7.1f%% %10.0f ns/token\n",
        'Lexer',
        $lexMs,
        $lexMs / $cleanMs * 100,
        $tokens > 0 ? $lexMs * 1e6 / $tokens : 0,
    );
    printf(
        "%-16s %8.0f ms %7.1f%% %10.0f ns/token\n",
        'State machine',
        $parseMs,
        $parseMs / $cleanMs * 100,
        $tokens > 0 ? $parseMs * 1e6 / $tokens : 0,
    );
    printf(
        "%-16s %8.0f ms %7.1f%% %10.0f ns/token\n",
        'Whole parse',
        $cleanMs,
        100.0,
        $tokens > 0 ? $cleanMs * 1e6 / $tokens : 0,
    );
}

$byLayer = [];
foreach ($rows as $row) {
    $byLayer[$row['layer']] = ($byLayer[$row['layer']] ?? 0) + $row['rawMs'];
}
arsort($byLayer);

echo "\n=== BY LAYER (xdebug, distorted — the split above is the real one) ===\n";
foreach ($byLayer as $layer => $ms) {
    printf(
        "%-18s %7.1f%%\n",
        $layer,
        $rawTotal > 0 ? $ms / $rawTotal * 100 : 0,
    );
}

echo "\n=== HOTTEST METHODS ===\n";
echo "profiler% = how much of the row is call price at this run's average;\n"
    . "            a high one means the row is mostly an artefact of being\n"
    . "            called often. Call counts are exact.\n";
printf(
    "%8s %9s %13s %11s %9s  %s\n",
    'self%',
    'profiler%',
    'calls',
    'per token',
    'ns/call',
    'method',
);

$shown = 0;
foreach ($rows as $row) {
    $pct = $rawTotal > 0 ? $row['rawMs'] / $rawTotal * 100 : 0;

    if ($shown >= $maxRows || $pct < 0.2) {
        break;
    }

    $price = $row['calls'] * $callPriceMs;

    printf(
        "%7.1f%% %8s %13s %11.2f %9.0f  %s\n",
        $pct,
        $row['rawMs'] > 0 && $callPriceMs > 0
            ? sprintf('%.0f%%', min(100, $price / $row['rawMs'] * 100))
            : '-',
        number_format($row['calls']),
        $tokens > 0 ? $row['calls'] / $tokens : 0,
        $row['calls'] > 0 ? $row['rawMs'] * 1e6 / $row['calls'] : 0,
        $row['name'],
    );
    $shown++;
}
