<?php



declare(strict_types=1);



/**

 * Profiling workload for the SQLite parser. Not a test — run it through

 * the xdebug profiler via `just profile [rounds]`, then read the report

 * from `php tools/profile_agg.php`.

 *

 * Parses the full valid test corpus a few warmup rounds (JIT settle),

 * then the profiled rounds, so the profile reflects steady-state parsing.

 */



require __DIR__ . '/../vendor/autoload.php';



use Bleksak\SqliteParser\Parser;

use Bleksak\SqliteParser\Tests\ParseQueryTest;



if (!extension_loaded('xdebug')) {

    echo "xdebug is not loaded; the profile will be empty.\n";

    echo "Use: just profile [rounds]\n";



    exit(1);

}



$rounds = max(1, (int) ($argv[1] ?? 20));



$corpus = [];

foreach (ParseQueryTest::validQueries() as [$sql]) {

    $corpus[] = $sql;

}

foreach (ParseQueryTest::expressions() as [$expr]) {

    $corpus[] = "SELECT {$expr} FROM t";

}



$parser = new Parser();



for ($w = 0; $w < 3; $w++) {

    foreach ($corpus as $sql) {

        $parser->parseStatement($sql);

    }

}



$wallMs = 0.0;

$t0 = \microtime(true);
for ($r = 0; $r < $rounds; $r++) {
    foreach ($corpus as $sql) {
        $parser->parseStatement($sql);
    }
}
$wallMs = (\microtime(true) - $t0) * 1000;

$metaDir = \dirname(__DIR__) . '/.profile';
if (!\is_dir($metaDir)) {
    \mkdir($metaDir, 0777, true);
}
file_put_contents(
    $metaDir . '/meta.json',
    \json_encode([
        'wallMs' => \round($wallMs, 1),
        'rounds' => $rounds,
        'statements' => \count($corpus),
    ]),
);


echo "Profiled {$rounds} rounds over " . \count($corpus) . " statements.\n";

