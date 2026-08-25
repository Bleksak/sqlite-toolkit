<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Tests;

use Bleksak\SqliteParser\Ast\Analyze;
use Bleksak\SqliteParser\Ast\Attach;
use Bleksak\SqliteParser\Ast\Begin;
use Bleksak\SqliteParser\Ast\BetweenExpr;
use Bleksak\SqliteParser\Ast\BinaryExpr;
use Bleksak\SqliteParser\Ast\BlobLiteral;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\CaseExpr;
use Bleksak\SqliteParser\Ast\Cast;
use Bleksak\SqliteParser\Ast\CollateExpr;
use Bleksak\SqliteParser\Ast\Commit;
use Bleksak\SqliteParser\Ast\CompoundSelect;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\CurrentTime;
use Bleksak\SqliteParser\Ast\DefaultValues;
use Bleksak\SqliteParser\Ast\Delete;
use Bleksak\SqliteParser\Ast\Detach;
use Bleksak\SqliteParser\Ast\DoNothing;
use Bleksak\SqliteParser\Ast\DotPath;
use Bleksak\SqliteParser\Ast\DoUpdate;
use Bleksak\SqliteParser\Ast\Enum\BeginMode;
use Bleksak\SqliteParser\Ast\Enum\CompoundOp;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;
use Bleksak\SqliteParser\Ast\Enum\CurrentTimeKind;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Enum\FrameBoundKind;
use Bleksak\SqliteParser\Ast\Enum\FrameExclude;
use Bleksak\SqliteParser\Ast\Enum\FrameKind;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\Enum\JoinType;
use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Ast\Enum\SortNulls;
use Bleksak\SqliteParser\Ast\Enum\SortOrder;
use Bleksak\SqliteParser\Ast\Exists;
use Bleksak\SqliteParser\Ast\Explain;
use Bleksak\SqliteParser\Ast\Expr;
use Bleksak\SqliteParser\Ast\FloatLiteral;
use Bleksak\SqliteParser\Ast\Frame;
use Bleksak\SqliteParser\Ast\FromTerm;
use Bleksak\SqliteParser\Ast\IndexHint;
use Bleksak\SqliteParser\Ast\InExpr;
use Bleksak\SqliteParser\Ast\InList;
use Bleksak\SqliteParser\Ast\InSelect;
use Bleksak\SqliteParser\Ast\Insert;
use Bleksak\SqliteParser\Ast\InTable;
use Bleksak\SqliteParser\Ast\IntegerLiteral;
use Bleksak\SqliteParser\Ast\IsExpr;
use Bleksak\SqliteParser\Ast\Join;
use Bleksak\SqliteParser\Ast\LikeExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\NullLiteral;
use Bleksak\SqliteParser\Ast\Parameter;
use Bleksak\SqliteParser\Ast\Pragma;
use Bleksak\SqliteParser\Ast\Reindex;
use Bleksak\SqliteParser\Ast\ReleaseSavepoint;
use Bleksak\SqliteParser\Ast\Rollback;
use Bleksak\SqliteParser\Ast\RollbackTo;
use Bleksak\SqliteParser\Ast\Savepoint;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SelectSource;
use Bleksak\SqliteParser\Ast\SingleSelect;
use Bleksak\SqliteParser\Ast\Star;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\StringLiteral;
use Bleksak\SqliteParser\Ast\Subquery;
use Bleksak\SqliteParser\Ast\UnaryExpr;
use Bleksak\SqliteParser\Ast\Update;
use Bleksak\SqliteParser\Ast\Vacuum;
use Bleksak\SqliteParser\Ast\Values;
use Bleksak\SqliteParser\Ast\ValuesSource;
use Bleksak\SqliteParser\Ast\Vector;
use Bleksak\SqliteParser\Ast\When;
use Bleksak\SqliteParser\ParseError;
use Bleksak\SqliteParser\Parser;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function array_map;
use function count;

/**
 * TDD corpus: SQL queries that must parse correctly.
 *
 * Each case asserts the top-level statement shape and, where it pins a
 * semantic decision (precedence, join type, literal decoding, keyword
 * fallback), the exact AST the spec requires.
 */
final class ParseQueryTest extends TestCase
{
    /**
     * @return iterable<string, array{0: string, 1: Closure(StatementInterface): void}>
     */
    public static function validQueries(): iterable
    {
        yield 'bare select' => [
            'SELECT 1;',
            static function (StatementInterface $s): void {
                $one = self::single($s);
                self::assertSame(Distinct::None, $one->distinct);
                self::assertNull($one->from);
                self::assertSame(
                    '1',
                    self::lit(
                        $one->items[0]->expr,
                        IntegerLiteral::class,
                    )->value,
                );
            },
        ];
        yield 'no trailing semicolon' => [
            'SELECT 1',
            static function (StatementInterface $s): void {
                self::assertSelect($s);
            },
        ];
        yield 'columns from table' => [
            'SELECT a, b FROM t',
            static function (StatementInterface $s): void {
                $one = self::single($s);
                self::assertCount(2, $one->items);
                self::assertCount(1, self::from($s));
                self::assertSame('t', self::from($s)[0]->source->name?->text);
            },
        ];
        yield 'star' => [
            'SELECT * FROM t',
            static function (StatementInterface $s): void {
                $item = self::single($s)->items[0];
                self::assertInstanceOf(Star::class, $item->expr);
                self::assertNull($item->starTable);
            },
        ];
        yield 'qualified star' => [
            'SELECT t.* FROM t',
            static function (StatementInterface $s): void {
                $item = self::single($s)->items[0];
                self::assertSame('t', $item->starTable?->text);
            },
        ];
        yield 'aliases' => [
            "SELECT 1 AS x, 2 y, 3 AS 'z' FROM t",
            static function (StatementInterface $s): void {
                $items = self::single($s)->items;
                self::assertSame('x', $items[0]->alias?->text);
                self::assertSame('y', $items[1]->alias?->text);
                self::assertSame('z', $items[2]->alias?->text);
                self::assertTrue($items[2]->alias?->quoted);
            },
        ];
        yield 'distinct and all' => [
            'SELECT DISTINCT a, b FROM t',
            static function (StatementInterface $s): void {
                self::assertSame(
                    Distinct::Distinct,
                    self::single($s)->distinct,
                );
            },
        ];
        yield 'select all' => [
            'SELECT ALL a FROM t',
            static function (StatementInterface $s): void {
                self::assertSame(Distinct::All, self::single($s)->distinct);
            },
        ];
        yield 'group by and having' => [
            'SELECT a, count(*) FROM t GROUP BY a HAVING count(*) > 1',
            static function (StatementInterface $s): void {
                $one = self::single($s);
                self::assertCount(1, $one->groupBy);
                self::assertInstanceOf(BinaryExpr::class, $one->having);
            },
        ];
        yield 'order by with nulls' => [
            'SELECT a FROM t ORDER BY a DESC, b NULLS LAST, 1',
            static function (StatementInterface $s): void {
                $order = self::single($s)->orderBy;
                self::assertCount(3, $order);
                self::assertSame(SortOrder::Desc, $order[0]->order);
                self::assertNull($order[0]->nulls);
                self::assertNull($order[1]->order);
                self::assertSame(SortNulls::Last, $order[1]->nulls);
                self::assertSame(
                    '1',
                    self::lit($order[2]->expr, IntegerLiteral::class)->value,
                );
            },
        ];
        yield 'limit' => [
            'SELECT a FROM t LIMIT 5',
            static function (StatementInterface $s): void {
                self::assertSame(
                    '5',
                    self::lit(
                        self::single($s)->limit?->count,
                        IntegerLiteral::class,
                    )->value,
                );
                self::assertNull(self::single($s)->limit?->offset);
            },
        ];
        yield 'limit offset' => [
            'SELECT a FROM t LIMIT 5 OFFSET 3',
            static function (StatementInterface $s): void {
                self::assertSame(
                    '3',
                    self::lit(
                        self::single($s)->limit?->offset,
                        IntegerLiteral::class,
                    )->value,
                );
            },
        ];
        yield 'limit comma form' => [
            'SELECT a FROM t LIMIT 5, 3',
            static function (StatementInterface $s): void {
                $limit = self::single($s)->limit;
                self::assertSame(
                    '5',
                    self::lit($limit?->count, IntegerLiteral::class)->value,
                );
                self::assertSame(
                    '3',
                    self::lit($limit?->offset, IntegerLiteral::class)->value,
                );
            },
        ];
        yield 'limit with parameter' => [
            'SELECT a FROM t LIMIT ?1',
            static function (StatementInterface $s): void {
                self::assertInstanceOf(
                    Parameter::class,
                    self::single($s)->limit?->count,
                );
            },
        ];
        yield 'literals' => [
            'SELECT 1, 3.14, .5, 1., 1e5, 1.e5, 2.5e-3, 0x1F, 1_000, 0x1_F, \'it\'\'s\', X\'FF01\', NULL FROM t',
            static function (StatementInterface $s): void {
                $exprs = self::exprs($s);
                self::assertInstanceOf(IntegerLiteral::class, $exprs[0]);
                self::assertSame('1', $exprs[0]->value);
                self::assertSame(
                    '3.14',
                    self::lit($exprs[1], FloatLiteral::class)->value,
                );
                self::assertSame(
                    '.5',
                    self::lit($exprs[2], FloatLiteral::class)->value,
                );
                self::assertSame(
                    '1.',
                    self::lit($exprs[3], FloatLiteral::class)->value,
                );
                self::assertSame(
                    '1e5',
                    self::lit($exprs[4], FloatLiteral::class)->value,
                );
                self::assertSame(
                    '1.e5',
                    self::lit($exprs[5], FloatLiteral::class)->value,
                );
                self::assertSame(
                    '2.5e-3',
                    self::lit($exprs[6], FloatLiteral::class)->value,
                );
                self::assertSame(
                    '31',
                    self::lit($exprs[7], IntegerLiteral::class)->value,
                );
                self::assertSame(
                    '1000',
                    self::lit($exprs[8], IntegerLiteral::class)->value,
                );
                self::assertSame(
                    '31',
                    self::lit($exprs[9], IntegerLiteral::class)->value,
                );
                self::assertSame(
                    "it's",
                    self::lit($exprs[10], StringLiteral::class)->value,
                );
                self::assertSame(
                    'FF01',
                    self::lit($exprs[11], BlobLiteral::class)->hex,
                );
                self::assertInstanceOf(NullLiteral::class, $exprs[12]);
            },
        ];
        yield 'hex literal is decimal text' => [
            'SELECT 0X1F FROM t',
            static function (StatementInterface $s): void {
                self::assertSame(
                    '31',
                    self::lit(
                        self::single($s)->items[0]->expr,
                        IntegerLiteral::class,
                    )->value,
                );
            },
        ];
        yield 'parameters' => [
            'SELECT ?, :name, $tcl, #hash, ?7 FROM t',
            static function (StatementInterface $s): void {
                $exprs = self::exprs($s);
                self::assertSame(
                    '?',
                    self::lit($exprs[0], Parameter::class)->prefix,
                );
                $named = self::lit($exprs[1], Parameter::class);
                self::assertSame(':', $named->prefix);
                self::assertSame('name', $named->name);
                self::assertSame(
                    '$',
                    self::lit($exprs[2], Parameter::class)->prefix,
                );
                self::assertSame(
                    '#',
                    self::lit($exprs[3], Parameter::class)->prefix,
                );
                self::assertSame(
                    '7',
                    self::lit($exprs[4], Parameter::class)->name,
                );
            },
        ];
        yield 'function calls' => [
            'SELECT f(), f(a, b), count(*), sum(DISTINCT x), avg(x ORDER BY y) FROM t',
            static function (StatementInterface $s): void {
                $exprs = self::exprs($s);
                self::assertSame([], self::lit($exprs[0], Call::class)->args);
                self::assertCount(2, self::lit($exprs[1], Call::class)->args);
                self::assertTrue(self::lit($exprs[2], Call::class)->star);
                self::assertSame(
                    Distinct::Distinct,
                    self::lit($exprs[3], Call::class)->distinct,
                );
                $orderBy = self::lit($exprs[4], Call::class)->orderBy;
                self::assertNotNull($orderBy);
                self::assertCount(1, $orderBy);
            },
        ];
        yield 'filter and over' => [
            'SELECT sum(x) FILTER (WHERE x > 0) OVER w FROM t',
            static function (StatementInterface $s): void {
                $expr = self::single($s)->items[0]->expr;
                self::assertInstanceOf(Call::class, $expr);
                $call = $expr;
                self::assertInstanceOf(BinaryExpr::class, $call->filter);
                self::assertSame('w', $call->window?->name?->text);
            },
        ];
        yield 'window spec' => [
            'SELECT sum(x) OVER (PARTITION BY y ORDER BY z ROWS BETWEEN 1 PRECEDING AND CURRENT ROW) FROM t',
            static function (StatementInterface $s): void {
                $expr = self::single($s)->items[0]->expr;
                self::assertInstanceOf(Call::class, $expr);
                $call = $expr;
                $spec = $call->window?->spec;
                self::assertNotNull($spec);
                self::assertCount(1, $spec->partitionBy);
                self::assertCount(1, $spec->orderBy);
                $frame = $spec->frame;
                self::assertNotNull($frame);
                self::assertSame(FrameKind::Rows, $frame->kind);
                self::assertSame(
                    FrameBoundKind::ExprPreceding,
                    $frame->start->kind,
                );
                self::assertNotNull($frame->end);
                self::assertSame(FrameBoundKind::CurrentRow, $frame->end->kind);
            },
        ];
        yield 'window spec range single bound' => [
            'SELECT sum(x) OVER (RANGE UNBOUNDED PRECEDING) FROM t',
            static function (StatementInterface $s): void {
                $expr = self::single($s)->items[0]->expr;
                self::assertInstanceOf(Call::class, $expr);
                $call = $expr;
                $frame = $call->window?->spec?->frame;
                self::assertSame(FrameKind::Range, $frame?->kind);
                self::assertSame(
                    FrameBoundKind::UnboundedPreceding,
                    $frame?->start?->kind,
                );
                self::assertNull($frame?->end);
            },
        ];
        yield 'window groups and exclude' => [
            'SELECT sum(x) OVER (GROUPS BETWEEN CURRENT ROW AND 1 FOLLOWING EXCLUDE TIES) FROM t',
            static function (StatementInterface $s): void {
                $frame = self::frameOf($s);
                self::assertSame(FrameKind::Groups, $frame->kind);
                self::assertSame(
                    FrameBoundKind::CurrentRow,
                    $frame->start->kind,
                );
                self::assertSame(
                    FrameBoundKind::ExprFollowing,
                    $frame->end?->kind,
                );
                self::assertSame(FrameExclude::Ties, $frame->exclude);
            },
        ];
        yield 'window clause' => [
            'SELECT sum(a) OVER w FROM t WINDOW w AS (PARTITION BY b)',
            static function (StatementInterface $s): void {
                $one = self::single($s);
                self::assertCount(1, $one->window);
                self::assertSame('w', $one->window[0]->name->text);
            },
        ];
        yield 'window clause base window' => [
            'SELECT 1 FROM t WINDOW w1 AS (ORDER BY a), w2 AS (w1 PARTITION BY b)',
            static function (StatementInterface $s): void {
                $one = self::single($s);
                self::assertCount(2, $one->window);
                self::assertSame('w1', $one->window[1]->spec->base?->text);
            },
        ];
        yield 'case simple' => [
            'SELECT CASE WHEN a THEN 1 ELSE 2 END FROM t',
            static function (StatementInterface $s): void {
                $expr = self::single($s)->items[0]->expr;
                self::assertInstanceOf(CaseExpr::class, $expr);
                $case = $expr;
                self::assertNull($case->operand);
                self::assertCount(1, $case->whens);
                self::assertInstanceOf(When::class, $case->whens[0]);
                self::assertNotNull($case->elseExpr);
            },
        ];
        yield 'case with operand' => [
            'SELECT CASE b WHEN 1 THEN \'x\' WHEN 2 THEN \'y\' END FROM t',
            static function (StatementInterface $s): void {
                $expr = self::single($s)->items[0]->expr;
                self::assertInstanceOf(CaseExpr::class, $expr);
                $case = $expr;
                self::assertInstanceOf(DotPath::class, $case->operand);
                self::assertCount(2, $case->whens);
                self::assertNull($case->elseExpr);
            },
        ];
        yield 'scalar subquery' => [
            'SELECT (SELECT max(a) FROM b) FROM c',
            static function (StatementInterface $s): void {
                self::assertInstanceOf(
                    Subquery::class,
                    self::single($s)->items[0]->expr,
                );
            },
        ];
        yield 'exists' => [
            'SELECT EXISTS (SELECT 1 FROM x) FROM t',
            static function (StatementInterface $s): void {
                self::assertInstanceOf(
                    Exists::class,
                    self::single($s)->items[0]->expr,
                );
            },
        ];
        yield 'cast' => [
            'SELECT CAST(a AS VARCHAR(255)) FROM t',
            static function (StatementInterface $s): void {
                $expr = self::single($s)->items[0]->expr;
                self::assertInstanceOf(Cast::class, $expr);
                $cast = $expr;
                self::assertSame('VARCHAR(255)', $cast->type->raw);
                self::assertSame(255, $cast->type->precision);
            },
        ];
        yield 'join inner' => [
            'SELECT * FROM a JOIN b ON a.x = b.x',
            static function (StatementInterface $s): void {
                $from = self::from($s);
                self::assertCount(2, $from);
                self::assertNull($from[0]->join);
                self::assertInstanceOf(Join::class, $from[1]->join);
                self::assertSame(JoinType::Inner, $from[1]->join->type);
                self::assertInstanceOf(BinaryExpr::class, $from[1]->join->on);
            },
        ];
        yield 'join cross' => [
            'SELECT * FROM a CROSS JOIN b',
            static function (StatementInterface $s): void {
                self::assertSame(JoinType::Cross, self::joinType($s));
            },
        ];
        yield 'join natural' => [
            'SELECT * FROM a NATURAL JOIN b',
            static function (StatementInterface $s): void {
                self::assertSame(JoinType::Natural, self::joinType($s));
            },
        ];
        yield 'join left outer using' => [
            'SELECT * FROM a LEFT OUTER JOIN b USING (x, y)',
            static function (StatementInterface $s): void {
                $join = self::lastJoin($s);
                self::assertSame(JoinType::Left, $join->type);
                $using = $join->using;
                self::assertNotNull($using);
                self::assertCount(2, $using);
            },
        ];
        yield 'join right and full' => [
            'SELECT * FROM a RIGHT JOIN b ON a.x = b.x',
            static function (StatementInterface $s): void {
                self::assertSame(JoinType::Right, self::joinType($s));
            },
        ];
        yield 'join full outer' => [
            'SELECT * FROM a FULL OUTER JOIN b ON a.x = b.x',
            static function (StatementInterface $s): void {
                self::assertSame(JoinType::Full, self::joinType($s));
            },
        ];
        yield 'comma join' => [
            'SELECT * FROM a, b',
            static function (StatementInterface $s): void {
                self::assertSame(JoinType::Comma, self::joinType($s));
            },
        ];
        yield 'nested join parens' => [
            'SELECT * FROM (a JOIN b ON a.x = b.x) AS j JOIN c ON j.y = c.y',
            static function (StatementInterface $s): void {
                $from = self::from($s);
                $paren = $from[0]->source;
                $parenTerms = $paren->parenTerms;
                self::assertNotNull($parenTerms);
                self::assertCount(2, $parenTerms);
                self::assertSame('j', $from[0]->alias?->text);
                self::assertSame(JoinType::Inner, $from[1]->join?->type);
            },
        ];
        yield 'database qualified table' => [
            'SELECT * FROM main.t AS x INDEXED BY i',
            static function (StatementInterface $s): void {
                $term = self::from($s)[0];
                self::assertSame('main', $term->source->db?->text);
                self::assertSame('x', $term->alias?->text);
                self::assertSame('i', $term->indexHint?->name?->text);
                self::assertFalse($term->indexHint?->notIndexed);
            },
        ];
        yield 'not indexed' => [
            'SELECT * FROM t NOT INDEXED',
            static function (StatementInterface $s): void {
                self::assertTrue(self::from($s)[0]->indexHint?->notIndexed);
            },
        ];
        yield 'table valued function' => [
            'SELECT * FROM generate_series(1, 10) AS g',
            static function (StatementInterface $s): void {
                $source = self::from($s)[0]->source;
                self::assertCount(2, $source->funcArgs);
                self::assertSame('g', self::from($s)[0]->alias?->text);
            },
        ];
        yield 'subquery in from' => [
            'SELECT * FROM (SELECT 1 AS x) AS s',
            static function (StatementInterface $s): void {
                self::assertNotNull(self::from($s)[0]->source->select);
            },
        ];
        yield 'cte simple' => [
            'WITH a AS (SELECT 1 AS x) SELECT * FROM a',
            static function (StatementInterface $s): void {
                $select = self::assertSelect($s);
                $ctes = $select->ctes;
                self::assertNotNull($ctes);
                self::assertCount(1, $ctes);
                self::assertSame('a', $ctes[0]->name->text);
                self::assertSame(CteMaterialized::Any, $ctes[0]->materialized);
            },
        ];
        yield 'cte columns and materialized' => [
            'WITH x("a") AS MATERIALIZED (SELECT 1) SELECT * FROM x',
            static function (StatementInterface $s): void {
                $ctes = self::assertSelect($s)->ctes;
                self::assertNotNull($ctes);
                $cte = $ctes[0];
                $columns = $cte->columns;
                self::assertNotNull($columns);
                self::assertSame('a', $columns[0]->text);
                self::assertSame(CteMaterialized::Yes, $cte->materialized);
            },
        ];
        yield 'cte not materialized' => [
            'WITH a AS NOT MATERIALIZED (SELECT 1) SELECT * FROM a',
            static function (StatementInterface $s): void {
                $ctes = self::assertSelect($s)->ctes;
                self::assertNotNull($ctes);
                self::assertSame(CteMaterialized::No, $ctes[0]->materialized);
            },
        ];
        yield 'recursive cte' => [
            'WITH RECURSIVE r(n) AS (SELECT 1 UNION ALL SELECT n + 1 FROM r WHERE n < 3) SELECT * FROM r',
            static function (StatementInterface $s): void {
                $select = self::assertSelect($s);
                self::assertTrue($select->recursive);
                $ctes = $select->ctes;
                self::assertNotNull($ctes);
                $columns = $ctes[0]->columns;
                self::assertNotNull($columns);
                self::assertSame('n', $columns[0]->text);
                self::assertInstanceOf(
                    CompoundSelect::class,
                    $ctes[0]->select->body,
                );
            },
        ];
        yield 'compound union' => [
            'SELECT 1 UNION SELECT 2',
            static function (StatementInterface $s): void {
                $body = self::assertSelect($s)->body;
                self::assertInstanceOf(CompoundSelect::class, $body);
                self::assertCount(1, $body->terms);
                self::assertSame(CompoundOp::Union, $body->terms[0]->op);
            },
        ];
        yield 'compound union all' => [
            'SELECT 1 UNION ALL SELECT 2',
            static function (StatementInterface $s): void {
                self::assertSame(CompoundOp::UnionAll, self::compoundOp($s));
            },
        ];
        yield 'compound except and intersect' => [
            'SELECT 1 EXCEPT SELECT 2',
            static function (StatementInterface $s): void {
                self::assertSame(CompoundOp::Except, self::compoundOp($s));
            },
        ];
        yield 'compound intersect' => [
            'SELECT 1 INTERSECT SELECT 2',
            static function (StatementInterface $s): void {
                self::assertSame(CompoundOp::Intersect, self::compoundOp($s));
            },
        ];
        yield 'compound chain left to right' => [
            'SELECT 1 UNION SELECT 2 EXCEPT SELECT 3',
            static function (StatementInterface $s): void {
                $body = self::assertSelect($s)->body;
                self::assertInstanceOf(CompoundSelect::class, $body);
                self::assertCount(2, $body->terms);
                self::assertSame(CompoundOp::Union, $body->terms[0]->op);
                self::assertSame(CompoundOp::Except, $body->terms[1]->op);
            },
        ];
        yield 'values as compound term' => [
            'VALUES (1) UNION SELECT 2',
            static function (StatementInterface $s): void {
                $body = self::assertSelect($s)->body;
                self::assertInstanceOf(CompoundSelect::class, $body);
                self::assertInstanceOf(Values::class, $body->first);
            },
        ];
        yield 'values rows' => [
            'VALUES (1, 2), (3, 4)',
            static function (StatementInterface $s): void {
                $body = self::assertSelect($s)->body;
                self::assertInstanceOf(Values::class, $body);
                self::assertCount(2, $body->rows);
                self::assertCount(2, $body->rows[1]);
            },
        ];
        yield 'explain select' => [
            'EXPLAIN SELECT 1',
            static function (StatementInterface $s): void {
                self::assertInstanceOf(Explain::class, $s);
                self::assertFalse($s->queryPlan);
                self::assertSelect($s->statement);
            },
        ];
        yield 'explain query plan' => [
            'EXPLAIN QUERY PLAN SELECT 1',
            static function (StatementInterface $s): void {
                self::assertInstanceOf(Explain::class, $s);
                self::assertTrue($s->queryPlan);
            },
        ];
        yield 'keywords as column names' => [
            'SELECT over, like, match, current, row FROM t',
            static function (StatementInterface $s): void {
                $names = ['over', 'like', 'match', 'current', 'row'];
                $exprs = self::exprs($s);
                foreach ($names as $i => $expected) {
                    self::assertSame(
                        $expected,
                        self::lit($exprs[$i], DotPath::class)->parts[0]->text,
                        "column {$expected}",
                    );
                }
            },
        ];
        yield 'join keyword as table name' => [
            'SELECT * FROM left AS l',
            static function (StatementInterface $s): void {
                self::assertSame(
                    'left',
                    self::from($s)[0]->source->name?->text,
                );
            },
        ];
        yield 'keyword as alias' => [
            'SELECT 1 AS row FROM t',
            static function (StatementInterface $s): void {
                self::assertSame(
                    'row',
                    self::single($s)->items[0]->alias?->text,
                );
            },
        ];
        yield 'current date is a value' => [
            'SELECT current_date FROM t',
            static function (StatementInterface $s): void {
                $expr = self::single($s)->items[0]->expr;
                self::assertInstanceOf(CurrentTime::class, $expr);
                self::assertSame(CurrentTimeKind::Date, $expr->kind);
            },
        ];
        yield 'quoted identifier forms' => [
            'SELECT "a b", `c` d FROM [tab] AS \'q\'',
            static function (StatementInterface $s): void {
                $items = self::single($s)->items;
                $path = self::lit($items[0]->expr, DotPath::class);
                self::assertSame('a b', $path->parts[0]->text);
                self::assertTrue($path->parts[0]->quoted);
                self::assertSame('d', $items[1]->alias?->text);
                $term = self::from($s)[0];
                self::assertSame('tab', $term->source->name?->text);
                self::assertSame('q', $term?->alias?->text);
            },
        ];
        yield 'dot path db table column' => [
            'SELECT main.t.a FROM t',
            static function (StatementInterface $s): void {
                $path = self::single($s)->items[0]->expr;
                self::assertInstanceOf(DotPath::class, $path);
                self::assertCount(3, $path->parts);
            },
        ];
        yield 'vector in select' => [
            'SELECT (a, b) FROM t',
            static function (StatementInterface $s): void {
                $expr = self::single($s)->items[0]->expr;
                self::assertInstanceOf(Vector::class, $expr);
                self::assertCount(2, $expr->items);
            },
        ];
        yield 'comments and bom' => [
            "\u{FEFF}/* block */ SELECT 1 -- trailing\nFROM t",
            static function (StatementInterface $s): void {
                self::assertSelect($s);
            },
        ];

        // ─── INSERT ────────────────────────────────────────────────

        yield 'insert values' => [
            "INSERT INTO t VALUES (1, 'a')",
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertSame('t', $ins->table->text);
                self::assertNull($ins->db);
                self::assertNull($ins->alias);
                self::assertNull($ins->ctes);
                self::assertNull($ins->policy);
                self::assertNull($ins->columns);
                self::assertInstanceOf(ValuesSource::class, $ins->source);
                $source = $ins->source;
                self::assertCount(1, $source->rows);
                self::assertCount(2, $source->rows[0]);
                self::assertSame(
                    '1',
                    self::lit(
                        $source->rows[0][0],
                        IntegerLiteral::class,
                    )->value,
                );
                self::assertSame(
                    'a',
                    self::lit($source->rows[0][1], StringLiteral::class)->value,
                );
                self::assertSame([], $ins->upserts);
                self::assertNull($ins->returning);
            },
        ];
        yield 'insert columns and select source' => [
            'INSERT INTO t (a, b) SELECT x, y FROM s',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                $columns = $ins->columns;
                self::assertNotNull($columns);
                self::assertCount(2, $columns);
                self::assertSame('a', $columns[0]->text);
                self::assertSame('b', $columns[1]->text);
                self::assertInstanceOf(SelectSource::class, $ins->source);
                self::assertSame([], $ins->upserts);
            },
        ];
        yield 'insert default values' => [
            'INSERT INTO t DEFAULT VALUES',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertNull($ins->columns);
                self::assertInstanceOf(DefaultValues::class, $ins->source);
                self::assertSame([], $ins->upserts);
                self::assertNull($ins->returning);
            },
        ];
        yield 'insert or replace policy' => [
            'INSERT OR REPLACE INTO t VALUES (1)',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertInstanceOf(ConflictPolicy::class, $ins->policy);
                $policy = $ins->policy;
                self::assertSame(ConflictPolicyKind::Replace, $policy->kind);
            },
        ];
        yield 'insert or ignore policy' => [
            'INSERT OR IGNORE INTO t VALUES (1)',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertInstanceOf(ConflictPolicy::class, $ins->policy);
                $policy = $ins->policy;
                self::assertSame(ConflictPolicyKind::Ignore, $policy->kind);
            },
        ];
        yield 'replace statement sets policy' => [
            'REPLACE INTO t VALUES (1)',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertInstanceOf(ConflictPolicy::class, $ins->policy);
                $policy = $ins->policy;
                self::assertSame(ConflictPolicyKind::Replace, $policy->kind);
            },
        ];
        yield 'insert with cte' => [
            'WITH c AS (SELECT 1 AS v) INSERT INTO t SELECT v FROM c',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                $ctes = $ins->ctes;
                self::assertNotNull($ctes);
                self::assertCount(1, $ctes);
                self::assertSame('c', $ctes[0]->name->text);
                self::assertInstanceOf(SelectSource::class, $ins->source);
            },
        ];
        yield 'insert db qualified table' => [
            'INSERT INTO d.t (a) VALUES (1)',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertSame('d', $ins->db?->text);
                self::assertSame('t', $ins->table->text);
            },
        ];
        yield 'insert upsert do nothing' => [
            'INSERT INTO t (a) VALUES (1) ON CONFLICT (a) DO NOTHING',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertCount(1, $ins->upserts);
                $upsert = $ins->upserts[0];
                $target = $upsert->target;
                self::assertNotNull($target);
                self::assertCount(1, $target);
                self::assertInstanceOf(DotPath::class, $target[0]->expr);
                $path = $target[0]->expr;
                self::assertCount(1, $path->parts);
                self::assertSame('a', $path->parts[0]->text);
                self::assertNull($upsert->targetWhere);
                self::assertInstanceOf(DoNothing::class, $upsert->action);
            },
        ];
        yield 'insert upsert do update' => [
            'INSERT INTO t (a, b) VALUES (1, 2) ON CONFLICT (a) DO UPDATE SET b = 10',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertCount(1, $ins->upserts);
                $upsert = $ins->upserts[0];
                self::assertInstanceOf(DoUpdate::class, $upsert->action);
                $action = $upsert->action;
                self::assertCount(1, $action->sets);
                self::assertCount(1, $action->sets[0]->columns);
                self::assertSame('b', $action->sets[0]->columns[0]->text);
                self::assertSame(
                    '10',
                    self::lit(
                        $action->sets[0]->value,
                        IntegerLiteral::class,
                    )->value,
                );
                self::assertNull($action->where);
            },
        ];
        yield 'insert upsert no target with where' => [
            'INSERT INTO t VALUES (1) ON CONFLICT DO UPDATE SET a = 2 WHERE a < 3',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertCount(1, $ins->upserts);
                $upsert = $ins->upserts[0];
                self::assertNull($upsert->target);
                self::assertInstanceOf(DoUpdate::class, $upsert->action);
                $action = $upsert->action;
                self::assertInstanceOf(BinaryExpr::class, $action->where);
                $where = $action->where;
                self::assertSame('<', $where->op);
            },
        ];
        yield 'insert multiple upserts' => [
            'INSERT INTO t (a, b) VALUES (1, 2)'
                . ' ON CONFLICT (a) DO UPDATE SET b = 1'
                . ' ON CONFLICT (b) DO UPDATE SET a = 0',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertCount(2, $ins->upserts);
                $target0 = $ins->upserts[0]->target;
                self::assertNotNull($target0);
                self::assertCount(1, $target0);
                $target1 = $ins->upserts[1]->target;
                self::assertNotNull($target1);
                self::assertCount(1, $target1);
            },
        ];
        yield 'insert returning' => [
            'INSERT INTO t (a) VALUES (1) RETURNING a, b',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                $returning = $ins->returning;
                self::assertNotNull($returning);
                self::assertCount(2, $returning);
            },
        ];
        yield 'insert multiple value rows' => [
            'INSERT INTO t VALUES (1), (2), (3)',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertInstanceOf(ValuesSource::class, $ins->source);
                $source = $ins->source;
                self::assertCount(3, $source->rows);
                self::assertCount(1, $source->rows[1]);
            },
        ];
        yield 'insert or rollback policy' => [
            'INSERT OR ROLLBACK INTO t VALUES (1)',
            static function (StatementInterface $s): void {
                $policy = self::assertInsert($s)->policy;
                self::assertInstanceOf(ConflictPolicy::class, $policy);
                self::assertSame(ConflictPolicyKind::Rollback, $policy->kind);
            },
        ];
        yield 'insert or abort policy' => [
            'INSERT OR ABORT INTO t VALUES (1)',
            static function (StatementInterface $s): void {
                $policy = self::assertInsert($s)->policy;
                self::assertInstanceOf(ConflictPolicy::class, $policy);
                self::assertSame(ConflictPolicyKind::Abort, $policy->kind);
            },
        ];
        yield 'insert or fail policy' => [
            'INSERT OR FAIL INTO t VALUES (1)',
            static function (StatementInterface $s): void {
                $policy = self::assertInsert($s)->policy;
                self::assertInstanceOf(ConflictPolicy::class, $policy);
                self::assertSame(ConflictPolicyKind::Fail, $policy->kind);
            },
        ];
        yield 'insert table alias' => [
            'INSERT INTO t AS x VALUES (1)',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertNull($ins->db);
                self::assertSame('t', $ins->table->text);
                self::assertSame('x', $ins->alias?->text);
            },
        ];
        yield 'insert recursive cte' => [
            'WITH RECURSIVE c AS (SELECT 1 AS v UNION ALL SELECT v + 1 FROM c WHERE v < 3)'
                . ' INSERT INTO t SELECT v FROM c',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                $ctes = $ins->ctes;
                self::assertNotNull($ctes);
                self::assertCount(1, $ctes);
                self::assertInstanceOf(SelectSource::class, $ins->source);
            },
        ];
        yield 'insert values with expressions and parameters' => [
            'INSERT INTO t (a, b) VALUES (:x, 1 + 1)',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertInstanceOf(ValuesSource::class, $ins->source);
                $source = $ins->source;
                $row = $source->rows[0];
                self::assertInstanceOf(Parameter::class, $row[0]);
                self::assertInstanceOf(BinaryExpr::class, $row[1]);
                $sum = $row[1];
                self::assertSame('+', $sum->op);
            },
        ];
        yield 'replace with columns' => [
            'REPLACE INTO t (a) VALUES (1)',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertInstanceOf(ConflictPolicy::class, $ins->policy);
                $policy = $ins->policy;
                self::assertSame(ConflictPolicyKind::Replace, $policy->kind);
                $columns = $ins->columns;
                self::assertNotNull($columns);
                self::assertCount(1, $columns);
            },
        ];
        yield 'insert upsert target where' => [
            'INSERT INTO t (a) VALUES (1) ON CONFLICT (a) WHERE a > 0 DO UPDATE SET a = 2',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                $upsert = $ins->upserts[0];
                self::assertInstanceOf(BinaryExpr::class, $upsert->targetWhere);
                $where = $upsert->targetWhere;
                self::assertSame('>', $where->op);
                self::assertInstanceOf(DoUpdate::class, $upsert->action);
            },
        ];
        yield 'insert upsert multi column target' => [
            'INSERT INTO t (a, b) VALUES (1, 2) ON CONFLICT (a, b) DO NOTHING',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                $target = $ins->upserts[0]->target;
                self::assertNotNull($target);
                self::assertCount(2, $target);
            },
        ];
        yield 'insert upsert multiple sets with excluded' => [
            'INSERT INTO t (a, b) VALUES (1, 2) ON CONFLICT (a)'
                . ' DO UPDATE SET b = excluded.b, a = 0',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                $action = $ins->upserts[0]->action;
                self::assertInstanceOf(DoUpdate::class, $action);
                self::assertCount(2, $action->sets);
                self::assertInstanceOf(DotPath::class, $action->sets[0]->value);
                $path = $action->sets[0]->value;
                self::assertCount(2, $path->parts);
                self::assertSame('excluded', $path->parts[0]->text);
                self::assertSame('b', $path->parts[1]->text);
                self::assertSame(
                    '0',
                    self::lit(
                        $action->sets[1]->value,
                        IntegerLiteral::class,
                    )->value,
                );
            },
        ];
        yield 'insert upsert tuple set' => [
            'INSERT INTO t (a, b) VALUES (1, 2) ON CONFLICT (a) DO UPDATE SET (b, a) = (3, 4)',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                $action = $ins->upserts[0]->action;
                self::assertInstanceOf(DoUpdate::class, $action);
                self::assertCount(1, $action->sets);
                self::assertCount(2, $action->sets[0]->columns);
                self::assertSame('b', $action->sets[0]->columns[0]->text);
                self::assertSame('a', $action->sets[0]->columns[1]->text);
                self::assertInstanceOf(Vector::class, $action->sets[0]->value);
                $vector = $action->sets[0]->value;
                self::assertCount(2, $vector->items);
            },
        ];
        yield 'update basic' => [
            'UPDATE t SET a = 1',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                self::assertSame('t', $upd->table->text);
                self::assertNull($upd->db);
                self::assertNull($upd->alias);
                self::assertNull($upd->policy);
                self::assertNull($upd->indexHint);
                self::assertNull($upd->from);
                self::assertNull($upd->where);
                self::assertNull($upd->returning);
                self::assertCount(1, $upd->sets);
                self::assertSame('a', $upd->sets[0]->columns[0]->text);
                self::assertSame(
                    '1',
                    self::lit(
                        $upd->sets[0]->value,
                        IntegerLiteral::class,
                    )->value,
                );
            },
        ];
        yield 'update multiple sets' => [
            'UPDATE t SET a = 1, b = 2, c = a + 1',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                self::assertCount(3, $upd->sets);
                self::assertSame('c', $upd->sets[2]->columns[0]->text);
                self::assertSame('+', self::bin($upd->sets[2]->value)->op);
            },
        ];
        yield 'update where' => [
            'UPDATE t SET a = 1 WHERE a < 5',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                self::assertSame('<', self::bin($upd->where)->op);
            },
        ];
        yield 'update returning' => [
            'UPDATE t SET a = 1 WHERE a < 5 RETURNING a, b',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                $returning = $upd->returning;
                self::assertNotNull($returning);
                self::assertCount(2, $returning);
            },
        ];
        yield 'update alias' => [
            'UPDATE t AS u SET a = 1',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                self::assertSame('u', $upd->alias?->text);
            },
        ];
        yield 'update db qualified' => [
            'UPDATE main.t SET a = 1',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                self::assertSame('main', $upd->db?->text);
                self::assertSame('t', $upd->table->text);
            },
        ];
        yield 'update quoted names' => [
            'UPDATE "t" SET "a" = 1',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                self::assertSame('t', $upd->table->text);
                self::assertTrue($upd->table->quoted);
                self::assertSame('a', $upd->sets[0]->columns[0]->text);
                self::assertTrue($upd->sets[0]->columns[0]->quoted);
            },
        ];
        yield 'update from' => [
            'UPDATE t SET a = u.x FROM u',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                $from = $upd->from;
                self::assertNotNull($from);
                self::assertCount(1, $from);
                self::assertSame('u', $from[0]->source->name?->text);
                self::assertCount(
                    2,
                    self::lit($upd->sets[0]->value, DotPath::class)->parts,
                );
            },
        ];
        yield 'update from multiple terms with where' => [
            'UPDATE t SET a = 1 FROM u, v WHERE t.id = v.id',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                $from = $upd->from;
                self::assertNotNull($from);
                self::assertCount(2, $from);
                self::assertSame('v', $from[1]->source->name?->text);
                self::assertSame('=', self::bin($upd->where)->op);
            },
        ];
        yield 'update from subquery' => [
            'UPDATE t SET a = 1 FROM (SELECT id FROM s) f WHERE t.id = f.id',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                $from = $upd->from;
                self::assertNotNull($from);
                self::assertCount(1, $from);
                self::assertSame('f', $from[0]->alias?->text);
                self::assertNotNull($from[0]->source->select);
            },
        ];
        yield 'update indexed by' => [
            'UPDATE t INDEXED BY idx SET a = 1',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                self::assertInstanceOf(IndexHint::class, $upd->indexHint);
                $hint = $upd->indexHint;
                self::assertFalse($hint->notIndexed);
                self::assertSame('idx', $hint->name?->text);
            },
        ];
        yield 'update not indexed' => [
            'UPDATE t NOT INDEXED SET a = 1',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                self::assertInstanceOf(IndexHint::class, $upd->indexHint);
                $hint = $upd->indexHint;
                self::assertTrue($hint->notIndexed);
                self::assertNull($hint->name);
            },
        ];
        yield 'update or rollback' => [
            'UPDATE OR ROLLBACK t SET a = 1',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                $policy = $upd->policy;
                self::assertInstanceOf(ConflictPolicy::class, $policy);
                self::assertSame(ConflictPolicyKind::Rollback, $policy->kind);
            },
        ];
        yield 'update with cte' => [
            'WITH c AS (SELECT 1 AS v) UPDATE t SET a = v FROM c',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                $ctes = $upd->ctes;
                self::assertNotNull($ctes);
                self::assertCount(1, $ctes);
                self::assertSame('c', $ctes[0]->name->text);
            },
        ];
        yield 'update tuple set' => [
            'UPDATE t SET (a, b) = (1, 2)',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                self::assertCount(1, $upd->sets);
                self::assertCount(2, $upd->sets[0]->columns);
                self::assertSame('a', $upd->sets[0]->columns[0]->text);
                self::assertInstanceOf(Vector::class, $upd->sets[0]->value);
            },
        ];
        yield 'update tuple set from subquery' => [
            'UPDATE t SET (a, b) = (SELECT x, y FROM s)',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                self::assertInstanceOf(Subquery::class, $upd->sets[0]->value);
            },
        ];
        yield 'delete basic' => [
            'DELETE FROM t',
            static function (StatementInterface $s): void {
                $del = self::assertDelete($s);
                self::assertSame('t', $del->table->text);
                self::assertNull($del->db);
                self::assertNull($del->alias);
                self::assertNull($del->indexHint);
                self::assertNull($del->where);
                self::assertNull($del->returning);
            },
        ];
        yield 'delete where' => [
            'DELETE FROM t WHERE a < 5',
            static function (StatementInterface $s): void {
                $del = self::assertDelete($s);
                self::assertSame('<', self::bin($del->where)->op);
            },
        ];
        yield 'delete returning' => [
            'DELETE FROM t WHERE a = 1 RETURNING a, b',
            static function (StatementInterface $s): void {
                $del = self::assertDelete($s);
                $returning = $del->returning;
                self::assertNotNull($returning);
                self::assertCount(2, $returning);
            },
        ];
        yield 'delete returning star' => [
            'DELETE FROM t RETURNING *',
            static function (StatementInterface $s): void {
                $del = self::assertDelete($s);
                $returning = $del->returning;
                self::assertNotNull($returning);
                self::assertCount(1, $returning);
                self::assertInstanceOf(Star::class, $returning[0]->expr);
            },
        ];
        yield 'delete alias' => [
            'DELETE FROM t AS u WHERE u.a = 1',
            static function (StatementInterface $s): void {
                $del = self::assertDelete($s);
                self::assertSame('u', $del->alias?->text);
                self::assertCount(
                    2,
                    self::lit(
                        self::bin($del->where)->left,
                        DotPath::class,
                    )->parts,
                );
            },
        ];
        yield 'delete db qualified' => [
            'DELETE FROM main.t WHERE a = 1',
            static function (StatementInterface $s): void {
                $del = self::assertDelete($s);
                self::assertSame('main', $del->db?->text);
                self::assertSame('t', $del->table->text);
            },
        ];
        yield 'delete quoted names' => [
            'DELETE FROM "t" WHERE "a" = 1',
            static function (StatementInterface $s): void {
                $del = self::assertDelete($s);
                self::assertSame('t', $del->table->text);
                self::assertTrue($del->table->quoted);
                $left = self::bin($del->where)->left;
                $path = self::lit($left, DotPath::class);
                self::assertCount(1, $path->parts);
                self::assertSame('a', $path->parts[0]->text);
                self::assertTrue($path->parts[0]->quoted);
            },
        ];
        yield 'delete indexed by' => [
            'DELETE FROM t INDEXED BY i WHERE a = 1',
            static function (StatementInterface $s): void {
                $del = self::assertDelete($s);
                self::assertInstanceOf(IndexHint::class, $del->indexHint);
                $hint = $del->indexHint;
                self::assertFalse($hint->notIndexed);
                self::assertSame('i', $hint->name?->text);
            },
        ];
        yield 'delete not indexed' => [
            'DELETE FROM t NOT INDEXED WHERE a = 1',
            static function (StatementInterface $s): void {
                $del = self::assertDelete($s);
                self::assertInstanceOf(IndexHint::class, $del->indexHint);
                $hint = $del->indexHint;
                self::assertTrue($hint->notIndexed);
                self::assertNull($hint->name);
            },
        ];
        yield 'delete with cte' => [
            'WITH c AS (SELECT id FROM s) DELETE FROM t WHERE a IN (SELECT v FROM c)',
            static function (StatementInterface $s): void {
                $del = self::assertDelete($s);
                $ctes = $del->ctes;
                self::assertNotNull($ctes);
                self::assertCount(1, $ctes);
                self::assertSame('c', $ctes[0]->name->text);
                self::assertInstanceOf(InExpr::class, $del->where);
            },
        ];

        // --- utility statements: transactions ---
        yield 'begin' => [
            'BEGIN;',
            static function (StatementInterface $s): void {
                $b = self::assertBegin($s);
                self::assertSame(BeginMode::Deferred, $b->mode);
                self::assertNull($b->name);
            },
        ];
        yield 'begin immediate' => [
            'BEGIN IMMEDIATE;',
            static function (StatementInterface $s): void {
                $b = self::assertBegin($s);
                self::assertSame(BeginMode::Immediate, $b->mode);
                self::assertNull($b->name);
            },
        ];
        yield 'begin exclusive' => [
            'BEGIN EXCLUSIVE;',
            static function (StatementInterface $s): void {
                $b = self::assertBegin($s);
                self::assertSame(BeginMode::Exclusive, $b->mode);
                self::assertNull($b->name);
            },
        ];
        yield 'begin deferred' => [
            'BEGIN DEFERRED;',
            static function (StatementInterface $s): void {
                $b = self::assertBegin($s);
                self::assertSame(BeginMode::Deferred, $b->mode);
                self::assertNull($b->name);
            },
        ];
        yield 'begin transaction' => [
            'BEGIN TRANSACTION;',
            static function (StatementInterface $s): void {
                $b = self::assertBegin($s);
                self::assertSame(BeginMode::Deferred, $b->mode);
                self::assertNull($b->name);
            },
        ];
        yield 'begin transaction named' => [
            'BEGIN TRANSACTION mytx;',
            static function (StatementInterface $s): void {
                $b = self::assertBegin($s);
                self::assertSame('mytx', $b->name?->text);
            },
        ];
        yield 'begin immediate transaction named' => [
            'BEGIN IMMEDIATE TRANSACTION tx1;',
            static function (StatementInterface $s): void {
                $b = self::assertBegin($s);
                self::assertSame(BeginMode::Immediate, $b->mode);
                self::assertSame('tx1', $b->name?->text);
            },
        ];
        yield 'commit' => [
            'COMMIT;',
            static function (StatementInterface $s): void {
                self::assertNull(self::assertCommit($s)->name);
            },
        ];
        yield 'commit transaction' => [
            'COMMIT TRANSACTION;',
            static function (StatementInterface $s): void {
                self::assertNull(self::assertCommit($s)->name);
            },
        ];
        yield 'commit transaction named' => [
            'COMMIT TRANSACTION tx1;',
            static function (StatementInterface $s): void {
                self::assertSame('tx1', self::assertCommit($s)->name?->text);
            },
        ];
        yield 'end' => [
            'END;',
            static function (StatementInterface $s): void {
                self::assertNull(self::assertCommit($s)->name);
            },
        ];
        yield 'end transaction named' => [
            'END TRANSACTION tx;',
            static function (StatementInterface $s): void {
                self::assertSame('tx', self::assertCommit($s)->name?->text);
            },
        ];
        yield 'rollback' => [
            'ROLLBACK;',
            static function (StatementInterface $s): void {
                self::assertNull(self::assertRollback($s)->name);
            },
        ];
        yield 'rollback transaction named' => [
            'ROLLBACK TRANSACTION tx;',
            static function (StatementInterface $s): void {
                self::assertSame('tx', self::assertRollback($s)->name?->text);
            },
        ];

        // --- utility statements: savepoints ---
        yield 'savepoint' => [
            'SAVEPOINT sp;',
            static function (StatementInterface $s): void {
                self::assertSame('sp', self::assertSavepoint($s)->name->text);
            },
        ];
        yield 'release' => [
            'RELEASE sp;',
            static function (StatementInterface $s): void {
                self::assertSame(
                    'sp',
                    self::assertReleaseSavepoint($s)->name->text,
                );
            },
        ];
        yield 'release savepoint' => [
            'RELEASE SAVEPOINT sp;',
            static function (StatementInterface $s): void {
                self::assertSame(
                    'sp',
                    self::assertReleaseSavepoint($s)->name->text,
                );
            },
        ];
        yield 'rollback to' => [
            'ROLLBACK TO sp;',
            static function (StatementInterface $s): void {
                self::assertSame('sp', self::assertRollbackTo($s)->name->text);
            },
        ];
        yield 'rollback to savepoint' => [
            'ROLLBACK TO SAVEPOINT sp;',
            static function (StatementInterface $s): void {
                self::assertSame('sp', self::assertRollbackTo($s)->name->text);
            },
        ];
        yield 'rollback transaction to savepoint' => [
            'ROLLBACK TRANSACTION TO SAVEPOINT sp;',
            static function (StatementInterface $s): void {
                self::assertSame('sp', self::assertRollbackTo($s)->name->text);
            },
        ];

        // --- utility statements: attach / detach ---
        yield 'attach' => [
            "ATTACH DATABASE 'file.db' AS data;",
            static function (StatementInterface $s): void {
                $a = self::assertAttach($s);
                self::assertSame(
                    'file.db',
                    self::lit($a->filename, StringLiteral::class)->value,
                );
                $alias = $a->alias;
                self::assertInstanceOf(Name::class, $alias);
                self::assertSame('data', $alias->text);
                self::assertFalse($alias->quoted);
                self::assertNull($a->key);
            },
        ];
        yield 'attach without database' => [
            "ATTACH 'f.db' AS d;",
            static function (StatementInterface $s): void {
                $a = self::assertAttach($s);
                self::assertSame(
                    'f.db',
                    self::lit($a->filename, StringLiteral::class)->value,
                );
                self::assertSame('d', self::assertName($a->alias)->text);
            },
        ];
        yield 'attach quoted alias' => [
            'ATTACH \'f.db\' AS "data";',
            static function (StatementInterface $s): void {
                $alias = self::assertName(self::assertAttach($s)->alias);
                self::assertSame('data', $alias->text);
                self::assertTrue($alias->quoted);
            },
        ];
        yield 'attach with key' => [
            "ATTACH DATABASE 'f.db' AS d KEY 'k';",
            static function (StatementInterface $s): void {
                $a = self::assertAttach($s);
                self::assertSame(
                    'k',
                    self::lit($a->key, StringLiteral::class)->value,
                );
            },
        ];
        yield 'attach parameter filename' => [
            'ATTACH DATABASE :file AS d;',
            static function (StatementInterface $s): void {
                self::assertInstanceOf(
                    Parameter::class,
                    self::assertAttach($s)->filename,
                );
            },
        ];
        yield 'detach' => [
            'DETACH data;',
            static function (StatementInterface $s): void {
                self::assertSame(
                    'data',
                    self::assertName(self::assertDetach($s)->name)->text,
                );
            },
        ];
        yield 'detach database string' => [
            "DETACH DATABASE 'file.db';",
            static function (StatementInterface $s): void {
                self::assertSame(
                    'file.db',
                    self::lit(
                        self::assertDetach($s)->name,
                        StringLiteral::class,
                    )->value,
                );
            },
        ];
        yield 'detach parameter' => [
            'DETACH DATABASE :d;',
            static function (StatementInterface $s): void {
                self::assertInstanceOf(
                    Parameter::class,
                    self::assertDetach($s)->name,
                );
            },
        ];

        // --- utility statements: pragma ---
        yield 'pragma getter' => [
            'PRAGMA page_size;',
            static function (StatementInterface $s): void {
                $p = self::assertPragma($s);
                self::assertSame('page_size', $p->name->text);
                self::assertNull($p->db);
                self::assertNull($p->value);
                self::assertNull($p->word);
            },
        ];
        yield 'pragma set number' => [
            'PRAGMA page_size = 4096;',
            static function (StatementInterface $s): void {
                $p = self::assertPragma($s);
                self::assertSame(
                    '4096',
                    self::lit($p->value, IntegerLiteral::class)->value,
                );
                self::assertNull($p->word);
            },
        ];
        yield 'pragma paren number' => [
            'PRAGMA page_size(4096);',
            static function (StatementInterface $s): void {
                $p = self::assertPragma($s);
                self::assertSame(
                    '4096',
                    self::lit($p->value, IntegerLiteral::class)->value,
                );
            },
        ];
        yield 'pragma set minus' => [
            'PRAGMA page_size = -1;',
            static function (StatementInterface $s): void {
                $p = self::assertPragma($s);
                $minus = self::un($p->value);
                self::assertSame('-', $minus->op);
                self::assertSame(
                    '1',
                    self::lit($minus->operand, IntegerLiteral::class)->value,
                );
                self::assertNull($p->word);
            },
        ];
        yield 'pragma paren minus' => [
            'PRAGMA cache_size(-2000);',
            static function (StatementInterface $s): void {
                $p = self::assertPragma($s);
                $minus = self::un($p->value);
                self::assertSame('-', $minus->op);
                self::assertSame(
                    '2000',
                    self::lit($minus->operand, IntegerLiteral::class)->value,
                );
            },
        ];
        yield 'pragma set plus' => [
            'PRAGMA page_size = +5;',
            static function (StatementInterface $s): void {
                $p = self::assertPragma($s);
                $plus = self::un($p->value);
                self::assertSame('+', $plus->op);
                self::assertSame(
                    '5',
                    self::lit($plus->operand, IntegerLiteral::class)->value,
                );
            },
        ];
        yield 'pragma word on' => [
            'PRAGMA foreign_keys = ON;',
            static function (StatementInterface $s): void {
                $p = self::assertPragma($s);
                self::assertNull($p->value);
                self::assertSame('ON', $p->word);
            },
        ];
        yield 'pragma word delete' => [
            'PRAGMA auto_vacuum = DELETE;',
            static function (StatementInterface $s): void {
                $p = self::assertPragma($s);
                self::assertNull($p->value);
                self::assertSame('DELETE', $p->word);
            },
        ];
        yield 'pragma word default' => [
            'PRAGMA auto_vacuum = DEFAULT;',
            static function (StatementInterface $s): void {
                $p = self::assertPragma($s);
                self::assertNull($p->value);
                self::assertSame('DEFAULT', $p->word);
            },
        ];
        yield 'pragma word plain' => [
            'PRAGMA journal_mode = WAL;',
            static function (StatementInterface $s): void {
                $p = self::assertPragma($s);
                self::assertNull($p->value);
                self::assertSame('WAL', $p->word);
            },
        ];
        yield 'pragma database qualified' => [
            'PRAGMA main.page_size = 5;',
            static function (StatementInterface $s): void {
                $p = self::assertPragma($s);
                self::assertSame('page_size', $p->name->text);
                self::assertSame('main', $p->db?->text);
                self::assertSame(
                    '5',
                    self::lit($p->value, IntegerLiteral::class)->value,
                );
            },
        ];

        // --- utility statements: vacuum / reindex / analyze ---
        yield 'vacuum' => [
            'VACUUM;',
            static function (StatementInterface $s): void {
                $v = self::assertVacuum($s);
                self::assertNull($v->db);
                self::assertNull($v->into);
            },
        ];
        yield 'vacuum database' => [
            'VACUUM main;',
            static function (StatementInterface $s): void {
                $v = self::assertVacuum($s);
                self::assertSame('main', $v->db?->text);
                self::assertNull($v->into);
            },
        ];
        yield 'vacuum into' => [
            "VACUUM INTO 'out.db';",
            static function (StatementInterface $s): void {
                $v = self::assertVacuum($s);
                self::assertNull($v->db);
                self::assertSame(
                    'out.db',
                    self::lit($v->into, StringLiteral::class)->value,
                );
            },
        ];
        yield 'vacuum database into' => [
            "VACUUM main INTO 'out.db';",
            static function (StatementInterface $s): void {
                $v = self::assertVacuum($s);
                self::assertSame('main', $v->db?->text);
                self::assertSame(
                    'out.db',
                    self::lit($v->into, StringLiteral::class)->value,
                );
            },
        ];
        yield 'reindex' => [
            'REINDEX;',
            static function (StatementInterface $s): void {
                $r = self::assertReindex($s);
                self::assertNull($r->name);
                self::assertNull($r->db);
            },
        ];
        yield 'reindex name' => [
            'REINDEX idx;',
            static function (StatementInterface $s): void {
                $r = self::assertReindex($s);
                self::assertSame('idx', $r->name?->text);
                self::assertNull($r->db);
            },
        ];
        yield 'reindex database qualified' => [
            'REINDEX main.idx;',
            static function (StatementInterface $s): void {
                $r = self::assertReindex($s);
                self::assertSame('idx', $r->name?->text);
                self::assertSame('main', $r->db?->text);
            },
        ];
        yield 'analyze' => [
            'ANALYZE;',
            static function (StatementInterface $s): void {
                $a = self::assertAnalyze($s);
                self::assertNull($a->name);
                self::assertNull($a->db);
            },
        ];
        yield 'analyze name' => [
            'ANALYZE t;',
            static function (StatementInterface $s): void {
                $a = self::assertAnalyze($s);
                self::assertSame('t', $a->name?->text);
                self::assertNull($a->db);
            },
        ];
        yield 'analyze database qualified' => [
            'ANALYZE main.t;',
            static function (StatementInterface $s): void {
                $a = self::assertAnalyze($s);
                self::assertSame('t', $a->name?->text);
                self::assertSame('main', $a->db?->text);
            },
        ];

        // --- explain over utility statements ---
        yield 'explain delete' => [
            'EXPLAIN DELETE FROM t;',
            static function (StatementInterface $s): void {
                self::assertInstanceOf(Explain::class, $s);
                self::assertFalse($s->queryPlan);
                self::assertDelete($s->statement);
            },
        ];
        yield 'explain query plan delete' => [
            'EXPLAIN QUERY PLAN DELETE FROM t;',
            static function (StatementInterface $s): void {
                self::assertInstanceOf(Explain::class, $s);
                self::assertTrue($s->queryPlan);
                self::assertDelete($s->statement);
            },
        ];
        yield 'explain vacuum' => [
            'EXPLAIN VACUUM;',
            static function (StatementInterface $s): void {
                self::assertInstanceOf(Explain::class, $s);
                self::assertVacuum($s->statement);
            },
        ];
    }

    #[DataProvider('validQueries')]
    public function testQueriesParse(string $sql, Closure $check): void
    {
        $parser = new Parser();
        $check($parser->parseStatement($sql));
    }

    /**
     * @return iterable<string, array{0: string, 1: Closure(Expr): void}>
     */
    public static function expressions(): iterable
    {
        yield 'precedence: a + b * c' => [
            'a + b * c',
            static function (Expr $e): void {
                $outer = self::bin($e);
                self::assertSame('+', $outer->op);
                self::assertSame('*', self::bin($outer->right)->op);
            },
        ];
        yield 'precedence: a - b - c left assoc' => [
            'a - b - c',
            static function (Expr $e): void {
                $outer = self::bin($e);
                self::assertSame('-', $outer->op);
                self::assertSame('-', self::bin($outer->left)->op);
            },
        ];
        yield 'precedence: not looser than and' => [
            'NOT a AND b',
            static function (Expr $e): void {
                $outer = self::bin($e);
                self::assertSame('and', $outer->op);
                self::assertSame('not', self::un($outer->left)->op);
            },
        ];
        yield 'precedence: not 1 = 2' => [
            'NOT 1 = 2',
            static function (Expr $e): void {
                $not = self::un($e);
                self::assertSame('not', $not->op);
                self::assertSame('=', self::bin($not->operand)->op);
            },
        ];
        yield 'precedence: or below and' => [
            'a AND b OR c',
            static function (Expr $e): void {
                $outer = self::bin($e);
                self::assertSame('or', $outer->op);
                self::assertSame('and', self::bin($outer->left)->op);
            },
        ];
        yield 'precedence: equality looser than comparison' => [
            'a < b AND c = d',
            static function (Expr $e): void {
                $outer = self::bin($e);
                self::assertSame('and', $outer->op);
                self::assertSame('<', self::bin($outer->left)->op);
                self::assertSame('=', self::bin($outer->right)->op);
            },
        ];
        yield 'precedence: unary minus tighter than concat' => [
            '-1 || 2',
            static function (Expr $e): void {
                $outer = self::bin($e);
                self::assertSame('||', $outer->op);
                self::assertSame('-', self::un($outer->left)->op);
            },
        ];
        yield 'precedence: unary minus tighter than times' => [
            '-a * b',
            static function (Expr $e): void {
                $outer = self::bin($e);
                self::assertSame('*', $outer->op);
                self::assertSame('-', self::un($outer->left)->op);
            },
        ];
        yield 'precedence: bitwise below plus' => [
            'a & b | c << d',
            static function (Expr $e): void {
                $outer = self::bin($e);
                self::assertSame('|', $outer->op);
                self::assertSame('&', self::bin($outer->left)->op);
                self::assertSame('<<', self::bin($outer->right)->op);
            },
        ];
        yield 'precedence: concat tighter than arrows' => [
            'a -> b || c ->> d',
            static function (Expr $e): void {
                $outer = self::bin($e);
                self::assertSame('->>', $outer->op);
                $inner = self::bin($outer->left);
                self::assertSame('||', $inner->op);
                self::assertSame('->', self::bin($inner->left)->op);
            },
        ];
        yield 'precedence: collate tighter than equality' => [
            "'a' = 'b' COLLATE NOCASE",
            static function (Expr $e): void {
                $outer = self::bin($e);
                self::assertSame('=', $outer->op);
                self::assertSame(
                    'NOCASE',
                    self::collate($outer->right)->collation->text,
                );
            },
        ];
        yield 'equality spellings' => [
            'a == b',
            static function (Expr $e): void {
                self::assertSame('=', self::bin($e)->op);
            },
        ];
        yield 'not-equality spellings' => [
            'a <> b',
            static function (Expr $e): void {
                self::assertSame('!=', self::bin($e)->op);
            },
        ];
        yield 'like with escape' => [
            'a LIKE b ESCAPE c',
            static function (Expr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                $like = $e;
                self::assertSame(LikeOp::Like, $like->op);
                self::assertFalse($like->not);
                self::assertInstanceOf(DotPath::class, $like->escape);
            },
        ];
        yield 'not like' => [
            'a NOT LIKE b',
            static function (Expr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                $like = $e;
                self::assertSame(LikeOp::Like, $like->op);
                self::assertTrue($like->not);
            },
        ];
        yield 'glob regexp match' => [
            'a GLOB b',
            static function (Expr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                self::assertSame(LikeOp::Glob, $e->op);
            },
        ];
        yield 'regexp' => [
            'a REGEXP b',
            static function (Expr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                self::assertSame(LikeOp::Regexp, $e->op);
            },
        ];
        yield 'match' => [
            'a MATCH b',
            static function (Expr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                self::assertSame(LikeOp::Match, $e->op);
            },
        ];
        yield 'is null' => [
            'a IS NULL',
            static function (Expr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                $is = $e;
                self::assertSame(IsMode::IsNull, $is->mode);
            },
        ];
        yield 'is not null' => [
            'a IS NOT NULL',
            static function (Expr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::IsNot, $e->mode);
            },
        ];
        yield 'is and is not' => [
            'a IS b',
            static function (Expr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::Is, $e->mode);
            },
        ];
        yield 'is not' => [
            'a IS NOT b',
            static function (Expr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::IsNot, $e->mode);
            },
        ];
        yield 'is distinct from' => [
            'a IS DISTINCT FROM b',
            static function (Expr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::IsNot, $e->mode);
            },
        ];
        yield 'is not distinct from' => [
            'a IS NOT DISTINCT FROM b',
            static function (Expr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::Is, $e->mode);
            },
        ];
        yield 'isnull and notnull postfix' => [
            'a ISNULL',
            static function (Expr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::IsNull, $e->mode);
                self::assertNull($e->right);
            },
        ];
        yield 'notnull postfix' => [
            'a NOTNULL',
            static function (Expr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::NotNull, $e->mode);
            },
        ];
        yield 'not null postfix' => [
            'a NOT NULL',
            static function (Expr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::NotNull, $e->mode);
            },
        ];
        yield 'between' => [
            'a BETWEEN 1 AND 2',
            static function (Expr $e): void {
                self::assertInstanceOf(BetweenExpr::class, $e);
                $between = $e;
                self::assertFalse($between->not);
                self::assertSame(
                    '2',
                    self::lit($between->high, IntegerLiteral::class)->value,
                );
            },
        ];
        yield 'not between binds before or' => [
            'a NOT BETWEEN 1 AND 2 OR b',
            static function (Expr $e): void {
                $outer = self::bin($e);
                self::assertSame('or', $outer->op);
                self::assertInstanceOf(BetweenExpr::class, $outer->left);
            },
        ];
        yield 'in list' => [
            'a IN (1, 2, 3)',
            static function (Expr $e): void {
                self::assertInstanceOf(InExpr::class, $e);
                $in = $e;
                self::assertFalse($in->not);
                self::assertInstanceOf(InList::class, $in->rhs);
                self::assertCount(3, $in->rhs->items);
            },
        ];
        yield 'not in empty list' => [
            'a NOT IN ()',
            static function (Expr $e): void {
                self::assertInstanceOf(InExpr::class, $e);
                $in = $e;
                self::assertTrue($in->not);
                self::assertInstanceOf(InList::class, $in->rhs);
                self::assertSame([], $in->rhs->items);
            },
        ];
        yield 'in select' => [
            'a IN (SELECT b FROM c)',
            static function (Expr $e): void {
                self::assertInstanceOf(InExpr::class, $e);
                self::assertInstanceOf(InSelect::class, $e->rhs);
            },
        ];
        yield 'in table' => [
            'a IN t2',
            static function (Expr $e): void {
                self::assertInstanceOf(InExpr::class, $e);
                self::assertInstanceOf(InTable::class, $e->rhs);
                self::assertSame('t2', $e->rhs->name?->text);
            },
        ];
        yield 'in table function' => [
            'a IN generate_series(1, 3)',
            static function (Expr $e): void {
                self::assertInstanceOf(InExpr::class, $e);
                self::assertInstanceOf(InTable::class, $e->rhs);
                self::assertCount(2, $e->rhs->funcArgs);
            },
        ];
        yield 'row value in' => [
            '(a, b) IN ((1, 2), (3, 4))',
            static function (Expr $e): void {
                self::assertInstanceOf(InExpr::class, $e);
                $in = $e;
                self::assertInstanceOf(Vector::class, $in->expr);
                self::assertInstanceOf(InList::class, $in->rhs);
                self::assertCount(2, $in->rhs->items);
            },
        ];
        yield 'unary plus and bitnot' => [
            '+a',
            static function (Expr $e): void {
                self::assertSame('+', self::un($e)->op);
            },
        ];
        yield 'bitnot' => [
            '~a',
            static function (Expr $e): void {
                self::assertSame('~', self::un($e)->op);
            },
        ];
        yield 'arrow operators' => [
            'a -> b',
            static function (Expr $e): void {
                self::assertSame('->', self::bin($e)->op);
            },
        ];
        yield 'parenthesized expression is grouping not vector' => [
            '(a)',
            static function (Expr $e): void {
                self::assertInstanceOf(DotPath::class, $e);
            },
        ];
    }

    #[DataProvider('expressions')]
    public function testExpressions(string $expr, Closure $check): void
    {
        $parser = new Parser();
        $stmt = $parser->parseStatement("SELECT {$expr} FROM t");
        $check(self::single($stmt)->items[0]->expr);
    }

    public function testScript(): void
    {
        $parser = new Parser();
        $statements = $parser->parseScript(
            "SELECT 1; SELECT 2;; -- comment\n; SELECT 3",
        );
        self::assertCount(3, $statements);
        foreach ($statements as $i => $statement) {
            self::assertSelect($statement);
            self::assertSame(
                (string) ($i + 1),
                self::lit(
                    self::single($statement)->items[0]->expr,
                    IntegerLiteral::class,
                )->value,
            );
        }
    }

    public function testEmptyScript(): void
    {
        $parser = new Parser();
        self::assertSame([], $parser->parseScript(';;; -- only a comment'));
    }

    public function testGetParametersFirstAppearanceOrder(): void
    {
        $parser = new Parser();
        $parser->parseStatement('SELECT ?, :a, ?, :a, :b FROM t');
        $params = $parser->getParameters();
        self::assertSame(
            ['?', ':a', '?', ':b'],
            array_map(
                static fn(Parameter $p): string => $p->prefix . $p->name,
                $params,
            ),
        );
        self::assertSame(
            [1, 2, 3, 4],
            array_map(static fn(Parameter $p): ?int => $p->index, $params),
        );
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function invalidQueries(): iterable
    {
        yield 'incomplete select' => ['SELECT'];
        yield 'bare cast keyword is not a column' => ['SELECT cast FROM t'];
        yield 'double number' => ['SELECT 1.2.3 FROM t'];
        yield 'unterminated string' => ["SELECT 'abc FROM t"];
        yield 'dangling exponent' => ['SELECT 1.5e FROM t'];
        yield 'separator in exponent' => ['SELECT 1_0e_5 FROM t'];
        yield 'number followed by ident' => ['SELECT 1x FROM t'];
        yield 'natural join with on clause' => [
            'SELECT * FROM a NATURAL JOIN b ON 1',
        ];
        yield 'group by without expression' => ['SELECT a FROM t GROUP BY'];
        yield 'insert without source' => ['INSERT INTO t'];
        yield 'insert with bad upsert action' => [
            'INSERT INTO t VALUES (1) ON CONFLICT (a) DO FOO',
        ];
        yield 'insert or without policy' => ['INSERT OR INTO t VALUES (1)'];
        yield 'insert values without row' => ['INSERT INTO t (a) VALUES'];
        yield 'insert upsert without source' => [
            'INSERT INTO t ON CONFLICT (a) DO NOTHING',
        ];
        yield 'update without set' => ['UPDATE t'];
        yield 'update set without value' => ['UPDATE t SET a ='];
        yield 'update or without policy' => ['UPDATE OR t SET a = 1'];
        yield 'update with limit' => ['UPDATE t SET a = 1 LIMIT 1'];
        yield 'update with order by' => ['UPDATE t SET a = 1 ORDER BY a'];
        yield 'delete without table' => ['DELETE FROM'];
        yield 'delete dangling where' => ['DELETE FROM t WHERE'];
        yield 'delete or conflict' => ['DELETE OR ABORT FROM t'];
        yield 'delete with from clause' => ['DELETE FROM t FROM u'];
        yield 'delete with limit' => ['DELETE FROM t LIMIT 1'];
        yield 'begin bad mode' => ['BEGIN FOO;'];
        yield 'savepoint without name' => ['SAVEPOINT;'];
        yield 'release without name' => ['RELEASE;'];
        yield 'rollback to without name' => ['ROLLBACK TO;'];
        yield 'commit to savepoint' => ['COMMIT TO sp;'];
        yield 'attach without as' => ["ATTACH DATABASE 'f.db' data;"];
        yield 'attach key without expr' => ["ATTACH DATABASE 'f.db' AS d KEY;"];
        yield 'detach without expr' => ['DETACH;'];
        yield 'pragma without name' => ['PRAGMA;'];
        yield 'pragma bare arg' => ['PRAGMA page_size 4096;'];
        yield 'pragma set without value' => ['PRAGMA page_size =;'];
        yield 'vacuum into without expr' => ['VACUUM INTO;'];
        yield 'two statements' => ['BEGIN; COMMIT'];
    }

    #[DataProvider('invalidQueries')]
    public function testInvalidQueries(string $sql): void
    {
        $this->expectException(ParseError::class);
        new Parser()->parseStatement($sql);
    }

    private static function assertSelect(StatementInterface $s): Select
    {
        self::assertInstanceOf(Select::class, $s);

        return $s;
    }

    private static function assertInsert(StatementInterface $s): Insert
    {
        self::assertInstanceOf(Insert::class, $s);

        return $s;
    }

    private static function assertUpdate(StatementInterface $s): Update
    {
        self::assertInstanceOf(Update::class, $s);

        return $s;
    }

    private static function assertDelete(StatementInterface $s): Delete
    {
        self::assertInstanceOf(Delete::class, $s);

        return $s;
    }

    private static function assertBegin(StatementInterface $s): Begin
    {
        self::assertInstanceOf(Begin::class, $s);

        return $s;
    }

    private static function assertCommit(StatementInterface $s): Commit
    {
        self::assertInstanceOf(Commit::class, $s);

        return $s;
    }

    private static function assertRollback(StatementInterface $s): Rollback
    {
        self::assertInstanceOf(Rollback::class, $s);

        return $s;
    }

    private static function assertSavepoint(StatementInterface $s): Savepoint
    {
        self::assertInstanceOf(Savepoint::class, $s);

        return $s;
    }

    private static function assertReleaseSavepoint(StatementInterface $s): ReleaseSavepoint
    {
        self::assertInstanceOf(ReleaseSavepoint::class, $s);

        return $s;
    }

    private static function assertRollbackTo(StatementInterface $s): RollbackTo
    {
        self::assertInstanceOf(RollbackTo::class, $s);

        return $s;
    }

    private static function assertAttach(StatementInterface $s): Attach
    {
        self::assertInstanceOf(Attach::class, $s);

        return $s;
    }

    private static function assertDetach(StatementInterface $s): Detach
    {
        self::assertInstanceOf(Detach::class, $s);

        return $s;
    }

    private static function assertPragma(StatementInterface $s): Pragma
    {
        self::assertInstanceOf(Pragma::class, $s);

        return $s;
    }

    private static function assertVacuum(StatementInterface $s): Vacuum
    {
        self::assertInstanceOf(Vacuum::class, $s);

        return $s;
    }

    private static function assertReindex(StatementInterface $s): Reindex
    {
        self::assertInstanceOf(Reindex::class, $s);

        return $s;
    }

    private static function assertAnalyze(StatementInterface $s): Analyze
    {
        self::assertInstanceOf(Analyze::class, $s);

        return $s;
    }

    private static function assertName(Expr $e): Name
    {
        self::assertInstanceOf(Name::class, $e);

        return $e;
    }

    private static function single(StatementInterface $s): SingleSelect
    {
        self::assertInstanceOf(Select::class, $s);
        self::assertInstanceOf(SingleSelect::class, $s->body);

        return $s->body;
    }

    /**
     * @template T of Expr
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private static function lit(?Expr $e, string $class): Expr
    {
        self::assertNotNull($e);
        self::assertInstanceOf($class, $e);

        return $e;
    }

    private static function bin(?Expr $e): BinaryExpr
    {
        self::assertNotNull($e);
        self::assertInstanceOf(BinaryExpr::class, $e);

        return $e;
    }

    private static function un(?Expr $e): UnaryExpr
    {
        self::assertNotNull($e);
        self::assertInstanceOf(UnaryExpr::class, $e);

        return $e;
    }

    private static function collate(?Expr $e): CollateExpr
    {
        self::assertNotNull($e);
        self::assertInstanceOf(CollateExpr::class, $e);

        return $e;
    }

    /**
     * @return list<Expr>
     */
    private static function exprs(StatementInterface $s): array
    {
        return array_map(self::exprOf(...), self::single($s)->items);
    }

    private static function exprOf(SelectItem $i): Expr
    {
        self::assertNotNull($i->expr);

        return $i->expr;
    }

    /**
     * @return list<FromTerm>
     */
    private static function from(StatementInterface $s): array
    {
        $from = self::single($s)->from;
        self::assertNotNull($from);

        return $from;
    }

    private static function lastJoin(StatementInterface $s): Join
    {
        $terms = self::from($s);
        $join = $terms[count($terms) - 1]->join;
        self::assertInstanceOf(Join::class, $join);

        return $join;
    }

    private static function joinType(StatementInterface $s): JoinType
    {
        return self::lastJoin($s)->type;
    }

    private static function compoundOp(StatementInterface $s): CompoundOp
    {
        $body = self::assertSelect($s)->body;
        self::assertInstanceOf(CompoundSelect::class, $body);

        return $body->terms[0]->op;
    }

    private static function frameOf(StatementInterface $s): Frame
    {
        $expr = self::single($s)->items[0]->expr;
        self::assertInstanceOf(Call::class, $expr);
        $call = $expr;

        self::assertNotNull($call->window);
        $window = $call->window;

        self::assertNotNull($window->spec);
        $spec = $window->spec;

        self::assertNotNull($spec->frame);

        return $spec->frame;
    }
}
