<?php

declare(strict_types=1);

/**
 * The workloads the benchmark and the profiler both run, so that what
 * the profiler blames is what the benchmark measures.
 */

use Bleksak\SqliteParser\Tests\ParseQueryTest;

/**
 * Every valid statement in the test corpus, plus each expression case
 * wrapped in a select. Short statements, so per-statement setup — a
 * machine, a generator, a lexer — is a real share of the cost, as it
 * is for a caller parsing one statement at a time.
 *
 * @return list<string>
 */
function corpus_statements(): array
{
    $corpus = [];

    foreach (ParseQueryTest::validQueries() as [$sql]) {
        $corpus[] = $sql;
    }

    foreach (ParseQueryTest::expressions() as [$expr]) {
        $corpus[] = "SELECT {$expr} FROM t";
    }

    return $corpus;
}

/**
 * One script of $count statements, cycling five shapes: a create, an
 * upsert, a windowed CTE, an update with a subquery, and a delete with
 * one. Long statements in a long script, so the state machine's own
 * work dominates rather than per-statement setup.
 */
function build_big_script(int $count): string
{
    $t = [];

    for ($i = 0; $i < $count; $i++) {
        $t[] = match ($i % 5) {
            0 => "CREATE TABLE t{$i} (id INTEGER PRIMARY KEY, a TEXT NOT NULL DEFAULT '', b REAL, c TEXT CHECK (c IN ('x', 'y')), UNIQUE (a, b))",
            1 => "INSERT INTO t{$i} (a, b) VALUES ('x', 1.5), ('y', 2.5), ('z', 3.5) ON CONFLICT (a) DO UPDATE SET b = excluded.b * 2 RETURNING id, a",
            2 => "WITH r AS (SELECT id, a, sum(b) OVER (PARTITION BY a ORDER BY id ROWS BETWEEN 1 PRECEDING AND CURRENT ROW) AS sb FROM t{$i}) SELECT r.a, max(r.sb) FROM r WHERE r.a IN ('x', 'y') GROUP BY r.a HAVING max(r.sb) > 0 ORDER BY 2 DESC LIMIT 10",
            3 => "UPDATE t{$i} SET a = CASE WHEN a = 'x' THEN 'y' ELSE a END, b = b + 1 WHERE b > (SELECT min(b) FROM t{$i}) RETURNING id",
            default => "DELETE FROM t{$i} WHERE a NOT IN (SELECT a FROM t{$i} GROUP BY a HAVING count(*) > 1)",
        };
    }

    return implode(";\n", $t) . ';';
}
