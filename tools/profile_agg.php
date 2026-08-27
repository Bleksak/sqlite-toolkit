<?php

declare(strict_types=1);

/**
 * Aggregate the newest xdebug cachegrind profile and print the time
 * spent in each method. Usage: php tools/profile_agg.php [dir]
 *
 * dir defaults to .profile/. Understands the xdebug 3.x numeric-ID
 * cachegrind format, gzip-compressed or plain.
 *
 * The xdebug line-time clock on this PHP build is not trustworthy in
 * absolute terms, so the report expresses time as % of the profiled
 * run and scales it to the wall time the profiled rounds actually took
 * (recorded in .profile/meta.json by tools/profile.php). Compare
 * machines / commits with `just bench`, not with these numbers.
 *
 * Columns:
 *   total%  time spent in the method INCLUDING time in the methods it
 *           calls (its whole subtree), as % of the profiled run
 *   self%   time spent executing the method's own lines only
 *   ms      total% scaled to the measured wall time of the profiled
 *           rounds (under xdebug, so inflated vs production)
 *   calls   how often the method was entered
 */

$dir = $argv[1] ?? __DIR__ . '/../.profile';
$maxRows = (int) ($argv[2] ?? 60);

$files = array_merge(
    glob(\rtrim($dir, '/') . '/cachegrind.out.*') ?: [],
    glob(\rtrim($dir, '/') . '/xdebug_*.xd*') ?: [],
);

if ($files === []) {
    echo "No xdebug_*.xd{,.gz} profile found in {$dir}.\n";
    echo "Run: just profile [rounds]\n";

    exit(1);
}

$files = array_map(
    static fn(string $f): array => [filemtime($f), $f],
    $files,
);
usort($files, static fn(array $a, array $b): int => $a[0] <=> $b[0]);
$file = $files[\count($files) - 1][1];

$fh = str_ends_with($file, '.gz')
    ? gzopen($file, 'r')
    : fopen($file, 'r');

if ($fh === false) {
    echo "Cannot open {$file}\n";

    exit(1);
}

$flMap = [];
$fnMap = [];
$selfTime = [];        // [fl][fn] => line-time units
$callsIn = [];         // [fl][fn] => number of times the method was entered
$edges = [];           // [fl][fn][cfl][cfn] => how often the caller called the callee
$curFl = null;
$curFn = null;
$cfl = null;
$cfn = null;

while (($line = fgets($fh)) !== false) {
    if (str_starts_with($line, 'fl=')) {
        $match = [];
        if (preg_match('/^fl=\((\d+)\)(?: (.*))?$/D', rtrim($line), $match) === 1) {
            $path = $match[2] ?? '';
            if ($path !== '') {
                $flMap[$match[1]] = $path;
            }
            $curFl = $match[1];
        }
    } elseif (str_starts_with($line, 'fn=')) {
        $match = [];
        if (preg_match('/^fn=\((\d+)\)(?: (.*))?$/D', rtrim($line), $match) === 1) {
            $name = $match[2] ?? '';
            if ($name !== '') {
                $fnMap[$match[1]] = $name;
            }
            $curFn = $match[1];
        }
    } elseif (str_starts_with($line, 'cfl=')) {
        $cfl = trim(substr($line, 4), " \n()");
    } elseif (str_starts_with($line, 'cfn=')) {
        $cfn = trim(substr($line, 4), " \n()");
    } elseif (str_starts_with($line, 'calls=')) {
        $n = (int) substr($line, 6, 20);
        if ($curFl !== null && $curFn !== null && $cfl !== null && $cfn !== null) {
            $callsIn[$cfl][$cfn] = ($callsIn[$cfl][$cfn] ?? 0) + $n;
            $edges[$curFl][$curFn][$cfl][$cfn] =
                ($edges[$curFl][$curFn][$cfl][$cfn] ?? 0) + $n;
        }
    } else {
        $parts = preg_split('/\s+/', rtrim($line));
        if ($parts[0] !== '' && ctype_digit($parts[0]) && $curFl !== null && $curFn !== null) {
            $selfTime[$curFl][$curFn] =
                ($selfTime[$curFl][$curFn] ?? 0) + (int) $parts[0];
        }
    }
}

fclose($fh);

$grand = 0;
foreach ($selfTime as $fns) {
    $grand += array_sum($fns);
}
if ($grand === 0) {
    echo "Profile is empty; was xdebug running in profile mode?\n";

    exit(1);
}

// wall time of the profiled rounds, recorded by tools/profile.php
$wallMs = 0.0;
$metaFile = \rtrim($dir, '/') . '/meta.json';
if (\is_file($metaFile)) {
    $meta = \json_decode((string) file_get_contents($metaFile), true);
    $wallMs = (float) ($meta['wallMs'] ?? 0.0);
}

/**
 * Total time of a method: its own self time plus, for every call edge,
 * the callee's average per-call time. Memoized; recursive edges
 * (parser descent) contribute self time only, which slightly
 * undercounts deep recursion and is fine for a hot-spot report.
 */
$done = [];
$visiting = [];

function totalOf(
    string $fl,
    string $fn,
    array $selfTime,
    array $edges,
    array $callsIn,
    array &$done,
    array &$visiting,
): float {
    $key = $fl . '|' . $fn;
    if (isset($done[$key])) {
        return $done[$key];
    }
    if (isset($visiting[$key])) {
        return (float) ($selfTime[$fl][$fn] ?? 0);
    }

    $visiting[$key] = true;
    $total = (float) ($selfTime[$fl][$fn] ?? 0);

    foreach (($edges[$fl][$fn] ?? []) as $cfl => $byCfn) {
        foreach ($byCfn as $cfn => $n) {
            $entered = (int) ($callsIn[$cfl][$cfn] ?? 0);
            if ($entered <= 0) {
                continue;
            }
            $total += $n * (totalOf((string) $cfl, (string) $cfn, $selfTime, $edges, $callsIn, $done, $visiting) / $entered);
        }
    }

    unset($visiting[$key]);
    $done[$key] = $total;

    return $total;
}

$rows = [];
foreach ($selfTime as $fl => $fns) {
    foreach ($fns as $fn => $ns) {
        $rows[] = [
            'key' => (string) $fl . '|' . (string) $fn,
            'fl' => (string) $fl,
            'fn' => (string) $fn,
            'self' => (int) $ns,
            'calls' => (int) ($callsIn[(string) $fl][(string) $fn] ?? 0),
            'total' => totalOf((string) $fl, (string) $fn, $selfTime, $edges, $callsIn, $done, $visiting),
        ];
    }
}
usort($rows, static fn(array $a, array $b): int =>
    (int) ($b['total'] - $a['total'])
);

$root = \dirname(__DIR__) . '/';

function label(string $fl, string $fn, array $flMap, array $fnMap, string $root): string
{
    $path = str_replace($root, '', $flMap[$fl] ?? $fl);
    $name = $fnMap[$fn] ?? $fn;

    if (str_contains($name, '->')) {
        $name = substr($name, strrpos($name, '->') + 2);
    } elseif (str_contains($name, '::')) {
        $name = substr($name, strrpos($name, '::') + 2);
    }

    return $name . ' [' . $path . ']';
}

echo "Profile: {$file}\n";
if ($wallMs > 0) {
    echo \sprintf("Wall time of profiled rounds: %.0f ms\n", $wallMs);
}
echo "Total profiled line-time: " . number_format($grand) . " units\n";
echo "(units are not wall time on this build; read % and ms, compare commits with `just bench`)\n\n";

echo "=== TIME PER METHOD ===\n";
echo "total% = time in the method including the methods it calls\n";
echo str_pad('total%', 9)
    . str_pad('self%', 8)
    . str_pad('ms', 9)
    . str_pad('calls', 11)
    . "method\n";

$shown = 0;
foreach ($rows as $row) {
    $totalPct = $row['total'] / $grand * 100;
    if ($totalPct < 0.1 || $shown >= $maxRows) {
        break;
    }
    $selfPct = $row['self'] / $grand * 100;
    $ms = $wallMs > 0 ? $row['total'] / $grand * $wallMs : 0.0;
    printf(
        "%8.1f%% %7.1f%% %8.0f %11d %s\n",
        $totalPct,
        $selfPct,
        $ms,
        $row['calls'],
        label($row['fl'], $row['fn'], $flMap, $fnMap, $root),
    );
    $shown++;
}

$fileTime = [];
foreach ($selfTime as $fl => $fns) {
    $fileTime[$fl] = ($fileTime[$fl] ?? 0) + array_sum($fns);
}

echo "\n=== BY FILE (self time) ===\n";
arsort($fileTime);
$topFiles = array_slice($fileTime, 0, 10, true);
foreach ($topFiles as $fl => $ns) {
    printf(
        "%7.1f%%  %s\n",
        $ns / $grand * 100,
        str_replace($root, '', $flMap[$fl] ?? $fl),
    );
}
