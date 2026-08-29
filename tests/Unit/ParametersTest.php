<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Tests;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Parameter;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SingleSelect;
use Bleksak\SqliteParser\Parser;
use Bleksak\SqliteParser\QueryBuilder\SelectBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * AbstractAstNode::parameters() — what a caller binds, and where in the
 * text each occurrence sits.
 */
final class ParametersTest extends TestCase
{
    /** @return list<string> "index:spelling" for each occurrence */
    private static function spellings(AbstractAstNode $node): array
    {
        return \array_map(
            static function (Parameter $p): string {
                // Nullable only for parameters built by hand through
                // Parameter::create(); anything the parser produced has
                // been numbered.
                self::assertNotNull($p->index);

                return $p->index . ':' . $p->prefix . $p->name;
            },
            $node->parameters(),
        );
    }

    private static function parse(string $sql): AbstractAstNode
    {
        return new Parser()->parse($sql)[0];
    }

    public function testEveryOccurrenceIsReturnedNotEveryParameter(): void
    {
        // ":a" twice is one thing to bind and two places in the text.
        self::assertSame(
            ['1:?', '2::a', '2::a', '3:?'],
            self::spellings(self::parse(
                'SELECT ? FROM t WHERE a = :a AND b = :a AND c = ?',
            )),
        );
    }

    public function testPrefixesAreDifferentParameters(): void
    {
        self::assertSame(
            ['1::a', '2:@a', '3:$a'],
            self::spellings(self::parse('SELECT :a, @a, $a')),
        );
    }

    public function testAStatementWithoutParametersReturnsNothing(): void
    {
        self::assertSame(
            [],
            self::parse('SELECT a FROM t WHERE b = 1')->parameters(),
        );
    }

    public function testSubqueryParametersBelongToTheStatement(): void
    {
        self::assertSame(
            ['1:?', '2::k', '3:?'],
            self::spellings(self::parse('SELECT ? FROM t WHERE id IN'
            . ' (SELECT id FROM u WHERE k = :k) LIMIT ?')),
        );
    }

    public function testItAnswersForAnyNodeNotOnlyAStatement(): void
    {
        $statement = self::parse('SELECT ?1 FROM t WHERE a = ?2 LIMIT ?3');

        self::assertInstanceOf(Select::class, $statement);

        $body = $statement->body;

        self::assertInstanceOf(SingleSelect::class, $body);

        $where = $body->where;

        self::assertInstanceOf(AbstractAstNode::class, $where);

        // Asked of the WHERE clause alone, only its own parameter.
        self::assertSame(['2:?2'], self::spellings($where));
    }

    public function testItWorksOnWhatTheQueryBuildersBuild(): void
    {
        $built = SelectBuilder::create('id')
            ->from('users')
            ->where('status = :status AND id > ?')
            ->build();

        self::assertSame(['1::status', '2:?'], self::spellings($built));
    }

    /**
     * Occurrences come back in source order. That holds because a node
     * declares its children in the order the grammar writes them, which
     * is a property of every constructor rather than something the walk
     * enforces — so it is checked across the clauses where the two
     * orders could most easily part company.
     *
     * @return iterable<string, array{0: string}>
     */
    public static function clauseProvider(): iterable
    {
        yield 'select clauses' => [
            'SELECT ?1 FROM t WHERE b = ?2 GROUP BY c HAVING d > ?3'
                . ' ORDER BY e LIMIT ?4 OFFSET ?5',
        ];
        yield 'cte before the select' => [
            'WITH c AS (SELECT ?1) SELECT ?2 FROM c WHERE x = ?3',
        ];
        yield 'update with returning' => [
            'UPDATE t SET a = ?1, b = ?2 WHERE c = ?3 RETURNING ?4',
        ];
        yield 'insert with upsert' => [
            'INSERT INTO t (a) VALUES (?1) ON CONFLICT (a)'
                . ' DO UPDATE SET b = ?2 RETURNING ?3',
        ];
        yield 'delete with a subquery' => [
            'DELETE FROM t WHERE a = ?1'
                . ' AND b IN (SELECT x FROM u WHERE y = ?2) RETURNING ?3',
        ];
        yield 'case expression' => [
            'SELECT CASE WHEN a = ?1 THEN ?2 ELSE ?3 END FROM t',
        ];
        yield 'join condition before the where' => [
            'SELECT a FROM t JOIN u ON u.k = ?1 WHERE t.z = ?2',
        ];
    }

    #[DataProvider('clauseProvider')]
    public function testOccurrencesComeBackInSourceOrder(string $sql): void
    {
        $offsets = \array_map(
            static fn(Parameter $p): int => $p->start,
            self::parse($sql)->parameters(),
        );

        $sorted = $offsets;
        \sort($sorted);

        self::assertSame($sorted, $offsets, "not in source order: {$sql}");
        self::assertNotSame([], $offsets);
    }
}
