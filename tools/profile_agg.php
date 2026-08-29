#!/usr/bin/env php
<?php

declare(strict_types=1);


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


$fileNames = [];
$funcNames = [];
$selfUnits = [];
$calls = [];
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


$meta = is_file($dir . '/meta.json')
    ? (array) json_decode((string) file_get_contents($dir . '/meta.json'), true)
    : [];

$profiledMs = (float) ($meta['profiledMs'] ?? 0.0);
$cleanMs = (float) ($meta['cleanMs'] ?? 0.0);
$lexMs = (float) ($meta['lexMs'] ?? 0.0);
$tokens = (int) ($meta['tokens'] ?? 0);
$statements = (int) ($meta['statements'] ?? 0) * (int) ($meta['rounds'] ?? 0);
$totalCalls = array_sum($calls);


$root = dirname(__DIR__) . '/';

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

$callPriceMs = $profiledMs > 0 && $cleanMs > 0 && $totalCalls > 0
    ? ($profiledMs - $cleanMs) / $totalCalls
    : 0.0;

usort($rows, static fn(array $a, array $b): int => $b['rawMs'] <=> $a['rawMs']);

$rawTotal = array_sum(array_column($rows, 'rawMs'));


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
