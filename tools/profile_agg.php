<?php

declare(strict_types=1);

/**
 * Aggregate the newest xdebug cachegrind profile and print the hottest
 * functions. Usage: php tools/profile_agg.php [dir]
 *
 * dir defaults to .profile/. Understands the xdebug 3.x numeric-ID
 * cachegrind format, gzip-compressed or plain.
 *
 * Report percentages and call counts, not absolute time: on some PHP
 * builds the profiler's line-time clock undercounts (a known 1-second
 * busy loop recorded 0.34s here), so only the relative distribution is
 * trustworthy. For real throughput use `just bench`.
 */

$dir = $argv[1] ?? __DIR__ . '/../.profile';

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
$selfTime = []; // [fl][fn] => nanoseconds
$calls = []; // [cfl][cfn] => count of calls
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
            $calls[$cfl][$cfn] = ($calls[$cfl][$cfn] ?? 0) + $n;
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

$root = \dirname(__DIR__) . '/';

function label(string $fl, string $fn, array $flMap, array $fnMap, string $root): string
{
    $path = $flMap[$fl] ?? $fl;
    $path = str_replace($root, '', $path);
    $name = $fnMap[$fn] ?? $fn;

    if (str_contains($name, '->')) {
        $name = substr($name, strrpos($name, '->') + 2);
    } elseif (str_contains($name, '::')) {
        $name = substr($name, strrpos($name, '::') + 2);
    }

    return $name . ' [' . $path . ']';
}

echo "Profile: {$file}\n";
echo "Total profiled time: " . number_format($grand) . " line-time units\n";
echo "(absolute time from this xdebug/PHP clock is unreliable; read the % )\n\n";

echo "=== TOP 25 BY SELF TIME ===\n";
echo str_pad('%', 8) . '  ' . str_pad('calls', 10) . "  function\n";

$rows = [];
foreach ($selfTime as $fl => $fns) {
    foreach ($fns as $fn => $ns) {
        $rows[$fl . '|' . $fn] = [$fl, $fn, $ns];
    }
}
usort($rows, static fn(array $a, array $b): int => $b[2] <=> $a[2]);
foreach (array_slice($rows, 0, 25) as [$fl, $fn, $ns]) {
    printf(
        "%7.1f%%  %10d  %s\n",
        $ns / $grand * 100,
        $calls[$fl][$fn] ?? 0,
        label((string) $fl, (string) $fn, $flMap, $fnMap, $root),
    );
}

$fileTime = [];
foreach ($selfTime as $fl => $fns) {
    $fileTime[$fl] = ($fileTime[$fl] ?? 0) + array_sum($fns);
}

echo "\n=== BY FILE ===\n";
arsort($fileTime);
$topFiles = array_slice($fileTime, 0, 10, true);
foreach ($topFiles as $fl => $ns) {
    printf(
        "%7.1f%%  %s\n",
        $ns / $grand * 100,
        str_replace($root, '', $flMap[$fl] ?? $fl),
    );
}
