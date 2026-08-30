<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Tests;

use Bleksak\SqliteToolkit\Ast\Parameter;
use Bleksak\SqliteToolkit\Ast\Select;
use Bleksak\SqliteToolkit\Ast\SingleSelect;
use Bleksak\SqliteToolkit\Parser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SQLite3;
use SQLite3Stmt;

final class EngineCrossCheckTest extends TestCase
{
    /** @var array<string, string> */
    private const array KNOWN_ENGINE_REJECTIONS = [
        'window clause base window' => '3.53.4 forbids PARTITION BY in a derived window spec; the 3.54 reference grammar allows it',
        'vector in select' => 'the engine rejects a row value as a result item at compile time ("row value misused"); the reference grammar accepts it at parse time',
        'table valued function' => 'generate_series is not built into this libsqlite build',
        'expr:in table function' => 'generate_series is not built into this libsqlite build',
        'insert table alias' => '3.53.4 rejects a table alias on INSERT; the 3.54 reference xfullname rule allows it (UPDATE/DELETE aliases work in both)',
        'create virtual table temp if not exists' => 'the engine\'s fts5 module rejects the temp schema; the grammar accepts it',
    ];

    /** @var list<string> */
    private const array STUB_FUNCTIONS = [
        'f',
        'g',
        'regexp',
        'begin',
        'end',
        'row',
    ];

    private const string FIXTURE = __DIR__ . '/../fixtures/fixture.sql';

    /** @return iterable<string, array{0: string}> */
    public static function validProvider(): iterable
    {
        foreach (ParseQueryTest::validQueries() as $name => [$sql]) {
            yield $name => [$sql];
        }
        foreach (ParseQueryTest::expressions() as $name => [$expr]) {
            yield "expr:{$name}" => ["SELECT {$expr} FROM t"];
        }
    }

    /** @return iterable<string, array{0: string}> */
    public static function invalidProvider(): iterable
    {
        foreach (ParseQueryTest::invalidQueries() as $name => [$sql]) {
            yield $name => [$sql];
        }
    }

    #[DataProvider('validProvider')]
    public function testEngineAccepts(string $sql): void
    {
        $name = (string) $this->dataName();
        if (isset(self::KNOWN_ENGINE_REJECTIONS[$name])) {
            self::markTestSkipped(
                'known engine divergence: '
                . self::KNOWN_ENGINE_REJECTIONS[$name],
            );
        }
        self::assertTrue(
            self::prepareOk($sql),
            "engine rejected a statement our parser accepts: {$sql}",
        );
    }

    /** @return iterable<string, array{0: string}> */
    public static function parameterProvider(): iterable
    {
        yield 'positional in order' => ['SELECT ?, ?, ?'];
        yield 'explicit number then positional' => ['SELECT ?2, ?'];
        yield 'explicit numbers out of order' => ['SELECT ?, ?3, ?, ?2'];
        yield 'the same explicit number twice' => ['SELECT ?1, ?1'];
        yield 'a name repeated' => ['SELECT :a, ?, :a'];
        yield 'every prefix' => ['SELECT :a, @b, $c, #d'];
        yield 'the same word under three prefixes' => ['SELECT :a, @a, $a'];
        yield 'a repeat and a different prefix' => ['SELECT :a, :a, @a'];
        yield 'names differing only in case' => ['SELECT :a, :A'];
        yield 'a name that looks like a number' => ['SELECT :5, ?'];
        yield 'everything at once' => ['SELECT ?, ?, ?5, ?, :x, :x'];
    }

    #[DataProvider('parameterProvider')]
    public function testParameterIndicesMatchTheEngine(string $sql): void
    {
        $statement = new Parser()->parse($sql)[0];

        self::assertInstanceOf(Select::class, $statement);

        $body = $statement->body;

        self::assertInstanceOf(SingleSelect::class, $body);

        $ours = [];

        foreach ($body->items as $item) {
            $expr = $item->expr;

            self::assertInstanceOf(Parameter::class, $expr);

            $ours[] = $expr->index;
        }

        $db = new SQLite3(':memory:');
        /** @var SQLite3Stmt|false $prepared */
        $prepared = self::quietly(
            static fn(): SQLite3Stmt|false => $db->prepare($sql),
        );

        self::assertInstanceOf(SQLite3Stmt::class, $prepared);

        for ($index = 1; $index <= $prepared->paramCount(); $index++) {
            $prepared->bindValue($index, $index, SQLITE3_INTEGER);
        }

        $result = $prepared->execute();

        self::assertNotFalse($result);

        $row = $result->fetchArray(SQLITE3_NUM);

        self::assertIsArray($row);

        $engine = \array_map(\intval(...), \array_values($row));

        self::assertSame(
            $engine,
            $ours,
            "parameter indices differ for: {$sql}",
        );

        $db->close();
    }

    #[DataProvider('invalidProvider')]
    public function testEngineRejects(string $sql): void
    {
        self::assertFalse(
            self::prepareOk($sql),
            "engine accepted a statement our parser rejects: {$sql}",
        );
    }

    private static function prepareOk(string $sql): bool
    {
        $db = self::dbFor($sql);

        try {
            return (
                self::quietly(
                    static fn(): SQLite3Stmt|false => $db->prepare($sql),
                ) instanceof SQLite3Stmt
            );
        } finally {
            $db->close();
        }
    }

    private static function dbFor(string $sql): SQLite3
    {
        $db = new SQLite3(':memory:');
        $db->exec((string) \file_get_contents(self::FIXTURE));

        $upper = \strtoupper(\ltrim($sql));
        if (\str_starts_with($upper, 'ALTER')) {
            $shape = 'CREATE TABLE t (a, b, CONSTRAINT c CHECK (a IS NOT NULL))';
            if (\str_contains($upper, 'RENAME COLUMN')) {
                $shape = 'CREATE TABLE t (a)';
            } elseif (
                \str_contains($upper, 'ADD COLUMN')
                || \preg_match('/\bADD\s+(COLUMN\s+)?A\b/', $upper) === 1
            ) {
                $shape = 'CREATE TABLE t (b)';
            }
            self::quietly(static fn(): bool => $db->exec(
                "DROP TABLE IF EXISTS t; {$shape}",
            ));
        }

        $matches = [];
        if (
            \preg_match(
                '/^\s*CREATE\s+(?:TEMP(?:ORARY)?\s+)?(?:VIRTUAL\s+)?(?:UNIQUE\s+)?(?:TABLE|VIEW|INDEX|TRIGGER)\s+(?:IF\s+NOT\s+EXISTS\s+)?([A-Za-z_][\w$]*(?:\.[A-Za-z_][\w$]*)?)/i',
                $sql,
                $matches,
            ) === 1
        ) {
            foreach (['TABLE', 'VIEW', 'INDEX', 'TRIGGER'] as $kind) {
                self::quietly(static fn(): bool => $db->exec(
                    "DROP {$kind} IF EXISTS {$matches[1]};",
                ));
            }
        }

        foreach (self::STUB_FUNCTIONS as $fn) {
            $db->createFunction($fn, static fn(): int => 1, -1);
        }

        return $db;
    }

    private static function quietly(callable $callback): mixed
    {
        \set_error_handler(static fn(): bool => true, \E_WARNING);

        try {
            return $callback();
        } finally {
            \restore_error_handler();
        }
    }
}
