<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Tests;

use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\Star;
use Bleksak\SqliteParser\Parser;
use Bleksak\SqliteParser\QueryBuilder\SelectBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SQLite3;

/** Select::columns() and SelectItem::outputName(). */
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
        // Both spellings of an alias, with and without AS.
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
        // A star needs the schema; an expression is named after the text
        // it was written with, which SQLite calls undefined.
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

        // A bare star, and a star qualified by a table: the two are told
        // apart by which of the two properties is set.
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
        // The engine calls them column1 and column2, which is not
        // something the statement writes.
        self::assertSame([], self::names('VALUES (1, 2)'));
    }

    /**
     * Where outputName() gives a name, it must be the name the engine
     * gives. Where it gives null it is saying the SQL does not decide,
     * and the engine is free to call the column what it likes.
     *
     * @return iterable<string, array{0: string, 1: list<string|null>}>
     */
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
        // Not decided by the SQL: no claim is made, so none is checked.
        // One item, not one column: a star is a single thing written
        // that stands for however many columns the table turns out to
        // have, so columns() counts items and the engine counts results.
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

        // A star stands for however many columns the schema has, so the
        // counts only line up where we name something.
        if (!\in_array(null, $expected, true)) {
            self::assertSame($engine, $ours, "column names differ for: {$sql}");
        }

        self::assertSame($expected, $ours);

        $db->close();
    }

    public function testItReadsWhatTheQueryBuilderBuilt(): void
    {
        // An alias is a SelectItem, not an expression, so it is built
        // as one — item() coerces bare expressions.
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
