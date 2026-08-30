<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Tests;

use Bleksak\SqliteToolkit\Ast\Select;
use Bleksak\SqliteToolkit\Ast\SelectItem;
use Bleksak\SqliteToolkit\Ast\Star;
use Bleksak\SqliteToolkit\Parser;
use Bleksak\SqliteToolkit\QueryBuilder\SelectBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SQLite3;

final class SelectColumnsTest extends TestCase
{
    private static function select(string $sql): Select
    {
        $statement = new Parser()->parse($sql)[0];

        self::assertInstanceOf(Select::class, $statement);

        return $statement;
    }

    /** @return list<string|null> */
    private static function names(string $sql): array
    {
        return \array_map(
            static fn(SelectItem $item): ?string => $item->outputName(),
            self::select($sql)->columns(),
        );
    }

    public function testAnAliasNamesTheColumn(): void
    {
        self::assertSame(
            ['x', 'bb'],
            self::names('SELECT a AS x, b bb FROM t'),
        );
    }

    public function testABareColumnNamesItself(): void
    {
        self::assertSame(['a', 'b'], self::names('SELECT a, b FROM t'));
    }

    public function testAQualifiedColumnIsNamedByItsLastPart(): void
    {
        self::assertSame(['a', 'c'], self::names('SELECT t.a, x.y.c FROM t'));
    }

    public function testWhatTheSqlCannotSayIsNull(): void
    {
        self::assertSame(
            [null, null, null],
            self::names('SELECT *, t.*, a + 1 FROM t'),
        );
    }

    public function testTheExpressionAndAliasAreBothReachable(): void
    {
        $columns = self::select('SELECT a + 1 AS total, * , t.* FROM t')
            ->columns();

        self::assertCount(3, $columns);

        self::assertSame('total', $columns[0]->alias?->text);
        self::assertNotNull($columns[0]->expr);

        self::assertInstanceOf(Star::class, $columns[1]->expr);
        self::assertNull($columns[1]->starTable);

        self::assertNull($columns[2]->expr);
        self::assertSame('t', $columns[2]->starTable?->text);
    }

    public function testACompoundTakesItsColumnsFromTheFirstArm(): void
    {
        self::assertSame(
            ['a'],
            self::names('SELECT a FROM t UNION SELECT c FROM u'),
        );
        self::assertSame(
            ['a'],
            self::names(
                'SELECT a FROM t UNION ALL SELECT c FROM u EXCEPT SELECT d FROM v',
            ),
        );
    }

    public function testValuesHasNoColumnExpressions(): void
    {
        self::assertSame([], self::names('VALUES (1, 2)'));
    }

    /** @return iterable<string, array{0: string, 1: list<string|null>}> */
    public static function engineNameProvider(): iterable
    {
        yield 'bare columns' => ['SELECT a, b FROM t', ['a', 'b']];
        yield 'aliases both ways' => [
            'SELECT a AS x, b bb FROM t',
            ['x', 'bb'],
        ];
        yield 'qualified' => ['SELECT t.a, t.b FROM t', ['a', 'b']];
        yield 'alias over an expression' => ['SELECT a + 1 AS n FROM t', ['n']];
        yield 'alias over a call' => ['SELECT count(*) AS n FROM t', ['n']];
        yield 'compound takes the first arm' => [
            'SELECT a FROM t UNION SELECT c FROM u',
            ['a'],
        ];
        yield 'quoted alias' => ['SELECT a AS "odd name" FROM t', ['odd name']];
        yield 'a star' => ['SELECT * FROM t', [null]];
        yield 'a bare expression' => ['SELECT a + 1 FROM t', [null]];
    }

    /** @param list<string|null> $expected */
    #[DataProvider('engineNameProvider')]
    public function testNamesAgreeWithTheEngine(
        string $sql,
        array $expected,
    ): void {
        $ours = self::names($sql);

        $db = new SQLite3(':memory:');
        $db->exec('CREATE TABLE t (a INT, b INT); CREATE TABLE u (c INT);');
        $result = $db->query($sql);

        self::assertNotFalse($result);

        $engine = [];

        for ($column = 0; $column < $result->numColumns(); $column++) {
            $engine[] = $result->columnName($column);
        }

        if (!\in_array(null, $expected, true)) {
            self::assertSame($engine, $ours, "column names differ for: {$sql}");
        }

        self::assertSame($expected, $ours);

        $db->close();
    }

    public function testItReadsWhatTheQueryBuilderBuilt(): void
    {
        $built = SelectBuilder::create('id')
            ->item(SelectItem::create(expr: 'name', alias: 'label'))
            ->from('users')
            ->build();

        self::assertSame(
            ['id', 'label'],
            \array_map(
                static fn(SelectItem $item): ?string => $item->outputName(),
                $built->columns(),
            ),
        );
    }
}
