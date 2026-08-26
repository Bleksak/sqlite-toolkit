<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Tests;

use Bleksak\SqliteParser\Parser;
use PHPUnit\Framework\TestCase;

final class SqlFormatterTest extends TestCase
{
    /**
     * Every valid corpus query must survive a format/re-parse round trip
     * with an identical AST, and formatting must be idempotent.
     *
     * @test
     */
    public function testRoundTripsTheWholeCorpus(): void
    {
        $parser = new Parser();
        $count = 0;

        foreach (ParseQueryTest::validQueries() as [$sql]) {
            $original = $parser->parseScript($sql);
            $formatted = $this->formatAll($original);

            $repeated = $parser->parseScript($formatted);

            // Spans differ because the formatted text has different byte
            // lengths; everything else must be identical.
            self::assertEquals(
                $this->withoutSpans($original),
                $this->withoutSpans($repeated),
                "round trip changed the AST for: {$sql}\n--- formatted ---\n{$formatted}",
            );
            self::assertSame(
                $formatted,
                $this->formatAll($repeated),
                "formatting is not idempotent for: {$sql}",
            );

            $count++;
        }

        self::assertGreaterThan(0, $count);
    }

    public function testPutsEveryChildOnItsOwnIndentedLine(): void
    {
        $ast = new Parser()->parseStatement(
            'SELECT a, count(*) FROM t WHERE a > 1 GROUP BY a HAVING count(*) > 1 ORDER BY a DESC LIMIT 5',
        );

        self::assertSame(<<<'SQL'
            SELECT
                a,
                count(*)
            FROM
                t
            WHERE
                a > 1
            GROUP BY
                a
            HAVING
                count(*) > 1
            ORDER BY
                a DESC
            LIMIT
                5
            SQL, $ast->toQuery());
    }

    public function testIndentsNestedNodesDeeper(): void
    {
        $ast = new Parser()->parseStatement(
            'SELECT * FROM a JOIN b ON a.x = b.x LEFT JOIN c USING (y)',
        );

        self::assertSame(<<<'SQL'
            SELECT
                *
            FROM
                a
                INNER JOIN
                    b
                ON
                    a.x = b.x
                LEFT JOIN
                    c
                USING (y)
            SQL, $ast->toQuery());
    }

    public function testBreaksLongParenthesizedContent(): void
    {
        $ast = new Parser()->parseStatement(
            'SELECT CASE WHEN a THEN (SELECT max(b) FROM c) ELSE 2 END FROM t WHERE a IN (1, 2)',
        );

        self::assertSame(<<<'SQL'
            SELECT
                CASE
                    WHEN a THEN (
                        SELECT
                            max(b)
                        FROM
                            c
                    )
                    ELSE 2
                END
            FROM
                t
            WHERE
                a IN (
                    1,
                    2
                )
            SQL, $ast->toQuery());
    }

    public function testFormatsUpsertsAndTriggers(): void
    {
        $parser = new Parser();

        self::assertSame(<<<'SQL'
            INSERT INTO
                t (a, b)
            VALUES
                (1, 2),
                (3, 4)
            ON CONFLICT (a)
            DO UPDATE
            SET
                b = excluded.b * 2
            SQL, $parser
            ->parseStatement(
                'INSERT INTO t (a, b) VALUES (1, 2), (3, 4) ON CONFLICT (a) DO UPDATE SET b = excluded.b * 2',
            )
            ->toQuery());

        self::assertSame(<<<'SQL'
            CREATE TRIGGER
                trg
            AFTER INSERT ON
                t
            FOR EACH ROW
            BEGIN
                UPDATE
                    t
                SET
                    a = 1;
                DELETE FROM
                    o;
            END
            SQL, $parser
            ->parseStatement(
                'CREATE TRIGGER trg AFTER INSERT ON t FOR EACH ROW BEGIN UPDATE t SET a = 1; DELETE FROM o; END',
            )
            ->toQuery());
    }

    public function testUsesTheConfiguredIndent(): void
    {
        $ast = new Parser()->parseStatement('SELECT a FROM t');

        self::assertSame("SELECT\n\ta\nFROM\n\tt", $ast->toQuery(indent: "\t"));
        self::assertSame("SELECT\n  a\nFROM\n  t", $ast->toQuery(indent: '  '));
    }

    /**
     * Strip the source-span properties (start/end) from an AST tree.
     */
    private function withoutSpans(mixed $value): mixed
    {
        if (\is_object($value)) {
            $out = [];
            foreach (\get_object_vars($value) as $key => $v) {
                if (
                    $key === 'start'
                    || $key === 'end'
                    || $key === 'startOffset'
                    || $key === 'endOffset'
                ) {
                    continue;
                }
                $out[$key] = $this->withoutSpans($v);
            }
            return [$value::class, $out];
        }

        if (\is_array($value)) {
            return \array_map($this->withoutSpans(...), $value);
        }

        return $value;
    }

    /**
     * @param list<\Bleksak\SqliteParser\Ast\StatementInterface> $statements
     */
    private function formatAll(array $statements): string
    {
        return \implode(";\n", \array_map(
            static fn(\Bleksak\SqliteParser\Ast\StatementInterface $stmt): string => $stmt->toQuery(),
            $statements,
        ));
    }
}
