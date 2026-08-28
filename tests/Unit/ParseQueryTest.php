<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Tests;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\AddCheckAction;
use Bleksak\SqliteParser\Ast\AddColumnAction;
use Bleksak\SqliteParser\Ast\AlterColumnNullAction;
use Bleksak\SqliteParser\Ast\AlterTable;
use Bleksak\SqliteParser\Ast\Analyze;
use Bleksak\SqliteParser\Ast\AsSelectBody;
use Bleksak\SqliteParser\Ast\Attach;
use Bleksak\SqliteParser\Ast\Begin;
use Bleksak\SqliteParser\Ast\BetweenExpr;
use Bleksak\SqliteParser\Ast\BinaryExpr;
use Bleksak\SqliteParser\Ast\BlobLiteral;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\CaseExpr;
use Bleksak\SqliteParser\Ast\Cast;
use Bleksak\SqliteParser\Ast\CheckConstraint;
use Bleksak\SqliteParser\Ast\CheckTableConstraint;
use Bleksak\SqliteParser\Ast\CollateConstraint;
use Bleksak\SqliteParser\Ast\CollateExpr;
use Bleksak\SqliteParser\Ast\ColumnListBody;
use Bleksak\SqliteParser\Ast\Commit;
use Bleksak\SqliteParser\Ast\CompoundSelect;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\ConstraintNamed;
use Bleksak\SqliteParser\Ast\ConstraintNamedTable;
use Bleksak\SqliteParser\Ast\CreateIndex;
use Bleksak\SqliteParser\Ast\CreateTable;
use Bleksak\SqliteParser\Ast\CreateTrigger;
use Bleksak\SqliteParser\Ast\CreateView;
use Bleksak\SqliteParser\Ast\CreateVirtualTable;
use Bleksak\SqliteParser\Ast\CurrentTime;
use Bleksak\SqliteParser\Ast\DefaultConstraint;
use Bleksak\SqliteParser\Ast\DefaultValues;
use Bleksak\SqliteParser\Ast\Delete;
use Bleksak\SqliteParser\Ast\Detach;
use Bleksak\SqliteParser\Ast\DoNothing;
use Bleksak\SqliteParser\Ast\DotPath;
use Bleksak\SqliteParser\Ast\DoUpdate;
use Bleksak\SqliteParser\Ast\Drop;
use Bleksak\SqliteParser\Ast\DropColumnAction;
use Bleksak\SqliteParser\Ast\DropConstraintAction;
use Bleksak\SqliteParser\Ast\Enum\BeginMode;
use Bleksak\SqliteParser\Ast\Enum\BinaryOperator;
use Bleksak\SqliteParser\Ast\Enum\CompoundOp;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;
use Bleksak\SqliteParser\Ast\Enum\CurrentTimeKind;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Enum\DropKind;
use Bleksak\SqliteParser\Ast\Enum\ForeignKeyActionKind;
use Bleksak\SqliteParser\Ast\Enum\FrameBoundKind;
use Bleksak\SqliteParser\Ast\Enum\FrameExclude;
use Bleksak\SqliteParser\Ast\Enum\FrameKind;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\Enum\JoinType;
use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Ast\Enum\SortNulls;
use Bleksak\SqliteParser\Ast\Enum\SortOrder;
use Bleksak\SqliteParser\Ast\Enum\TriggerEventKind;
use Bleksak\SqliteParser\Ast\Enum\TriggerTiming;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Ast\Exists;
use Bleksak\SqliteParser\Ast\Explain;
use Bleksak\SqliteParser\Ast\FloatLiteral;
use Bleksak\SqliteParser\Ast\ForeignKeyColumnConstraint;
use Bleksak\SqliteParser\Ast\ForeignKeyTableConstraint;
use Bleksak\SqliteParser\Ast\Frame;
use Bleksak\SqliteParser\Ast\FromTerm;
use Bleksak\SqliteParser\Ast\GeneratedColumnConstraint;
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
use Bleksak\SqliteParser\Ast\NotNullConstraint;
use Bleksak\SqliteParser\Ast\NullConstraint;
use Bleksak\SqliteParser\Ast\NullLiteral;
use Bleksak\SqliteParser\Ast\Parameter;
use Bleksak\SqliteParser\Ast\Pragma;
use Bleksak\SqliteParser\Ast\PrimaryKeyConstraint;
use Bleksak\SqliteParser\Ast\PrimaryKeyTableConstraint;
use Bleksak\SqliteParser\Ast\Reindex;
use Bleksak\SqliteParser\Ast\ReleaseSavepoint;
use Bleksak\SqliteParser\Ast\RenameColumnAction;
use Bleksak\SqliteParser\Ast\RenameTableAction;
use Bleksak\SqliteParser\Ast\Rollback;
use Bleksak\SqliteParser\Ast\RollbackTo;
use Bleksak\SqliteParser\Ast\Savepoint;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SelectSource;
use Bleksak\SqliteParser\Ast\SingleSelect;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Ast\Star;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Ast\StringLiteral;
use Bleksak\SqliteParser\Ast\Subquery;
use Bleksak\SqliteParser\Ast\UnaryExpr;
use Bleksak\SqliteParser\Ast\UniqueConstraint;
use Bleksak\SqliteParser\Ast\UniqueTableConstraint;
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
                self::assertCount(0, $one->from);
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
        yield 'select where' => [
            'SELECT a FROM t WHERE a = 1;',
            static function (StatementInterface $s): void {
                $one = self::single($s);
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($one->where)->op,
                );
            },
        ];
        yield 'select where and' => [
            'SELECT a FROM t WHERE a = 1 AND b = 2;',
            static function (StatementInterface $s): void {
                $one = self::single($s);
                $and = self::bin($one->where);
                self::assertSame(BinaryOperator::And, $and->op);
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($and->left)->op,
                );
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($and->right)->op,
                );
            },
        ];
        yield 'select where bare and' => [
            'SELECT a FROM t WHERE a AND b;',
            static function (StatementInterface $s): void {
                $one = self::single($s);
                $and = self::bin($one->where);
                self::assertSame(BinaryOperator::And, $and->op);
                self::assertInstanceOf(Name::class, $and->left);
                self::assertInstanceOf(Name::class, $and->right);
            },
        ];
        yield 'select where or precedence' => [
            'SELECT a FROM t WHERE a OR b AND c;',
            static function (StatementInterface $s): void {
                $one = self::single($s);
                $or = self::bin($one->where);
                self::assertSame(BinaryOperator::Or, $or->op);
                self::assertInstanceOf(Name::class, $or->left);
                self::assertSame(
                    BinaryOperator::And,
                    self::bin($or->right)->op,
                );
            },
        ];
        yield 'select where and or mix' => [
            'SELECT a FROM t WHERE a = 1 AND b = 2 OR c = 3;',
            static function (StatementInterface $s): void {
                $one = self::single($s);
                $or = self::bin($one->where);
                self::assertSame(BinaryOperator::Or, $or->op);
                $and = self::bin($or->left);
                self::assertSame(BinaryOperator::And, $and->op);
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($and->left)->op,
                );
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($and->right)->op,
                );
            },
        ];
        yield 'select where not' => [
            'SELECT a FROM t WHERE NOT a;',
            static function (StatementInterface $s): void {
                $not = self::un(self::single($s)->where);
                self::assertSame(UnaryOperator::Not, $not->op);
                self::assertInstanceOf(Name::class, $not->operand);
            },
        ];
        yield 'select where not precedence' => [
            'SELECT a FROM t WHERE NOT a = 1;',
            static function (StatementInterface $s): void {
                $not = self::un(self::single($s)->where);
                self::assertSame(UnaryOperator::Not, $not->op);
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($not->operand)->op,
                );
            },
        ];
        yield 'select where unary minus' => [
            'SELECT a FROM t WHERE -a = 1;',
            static function (StatementInterface $s): void {
                $eq = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Equal, $eq->op);
                $minus = self::un($eq->left);
                self::assertSame(UnaryOperator::Minus, $minus->op);
            },
        ];
        yield 'select where right not' => [
            'SELECT a FROM t WHERE a = NOT b;',
            static function (StatementInterface $s): void {
                $eq = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Equal, $eq->op);
                $not = self::un($eq->right);
                self::assertSame(UnaryOperator::Not, $not->op);
                self::assertInstanceOf(Name::class, $not->operand);
            },
        ];
        yield 'select where bitnot' => [
            'SELECT a FROM t WHERE ~1;',
            static function (StatementInterface $s): void {
                $bitnot = self::un(self::single($s)->where);
                self::assertSame(UnaryOperator::BitNot, $bitnot->op);
            },
        ];
        yield 'select where mixed prefixes' => [
            'SELECT a FROM t WHERE NOT -a;',
            static function (StatementInterface $s): void {
                $not = self::un(self::single($s)->where);
                self::assertSame(UnaryOperator::Not, $not->op);
                $minus = self::un($not->operand);
                self::assertSame(UnaryOperator::Minus, $minus->op);
            },
        ];
        yield 'select where in list' => [
            'SELECT a FROM t WHERE a IN (1, 2);',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(InExpr::class, $where);
                \assert($where instanceof InExpr);
                self::assertFalse($where->not);
                self::assertInstanceOf(InList::class, $where->rhs);
                \assert($where->rhs instanceof InList);
                self::assertCount(2, $where->rhs->items);
            },
        ];
        yield 'select where in table' => [
            'SELECT a FROM t WHERE a IN x;',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(InExpr::class, $where);
                \assert($where instanceof InExpr);
                self::assertInstanceOf(InTable::class, $where->rhs);
                \assert($where->rhs instanceof InTable);
                self::assertSame('x', $where->rhs->name?->text);
            },
        ];
        yield 'select where not in' => [
            'SELECT a FROM t WHERE a NOT IN (1);',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(InExpr::class, $where);
                \assert($where instanceof InExpr);
                self::assertTrue($where->not);
                self::assertInstanceOf(InList::class, $where->rhs);
            },
        ];
        yield 'select where in empty' => [
            'SELECT a FROM t WHERE a IN ();',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(InExpr::class, $where);
                \assert($where instanceof InExpr);
                self::assertInstanceOf(InList::class, $where->rhs);
                \assert($where->rhs instanceof InList);
                self::assertCount(0, $where->rhs->items);
            },
        ];
        yield 'select where in names' => [
            'SELECT a FROM t WHERE a IN (t.a, t.b);',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(InExpr::class, $where);
                \assert($where instanceof InExpr);
                self::assertInstanceOf(InList::class, $where->rhs);
                \assert($where->rhs instanceof InList);
                self::assertInstanceOf(DotPath::class, $where->rhs->items[0]);
                self::assertInstanceOf(DotPath::class, $where->rhs->items[1]);
            },
        ];
        yield 'select where between' => [
            'SELECT a FROM t WHERE a BETWEEN 1 AND 9;',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(BetweenExpr::class, $where);
                \assert($where instanceof BetweenExpr);
                self::assertFalse($where->not);
                self::assertInstanceOf(IntegerLiteral::class, $where->low);
                self::assertInstanceOf(IntegerLiteral::class, $where->high);
            },
        ];
        yield 'select where not between' => [
            'SELECT a FROM t WHERE a NOT BETWEEN 1 AND 9;',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(BetweenExpr::class, $where);
                \assert($where instanceof BetweenExpr);
                self::assertTrue($where->not);
            },
        ];
        yield 'select where is null' => [
            'SELECT a FROM t WHERE a IS NULL;',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(IsExpr::class, $where);
                \assert($where instanceof IsExpr);
                self::assertSame(IsMode::IsNull, $where->mode);
                self::assertNull($where->right);
            },
        ];
        yield 'select where is not null' => [
            'SELECT a FROM t WHERE a IS NOT NULL;',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(IsExpr::class, $where);
                \assert($where instanceof IsExpr);
                self::assertSame(IsMode::NotNull, $where->mode);
                self::assertNull($where->right);
            },
        ];
        yield 'select where is' => [
            'SELECT a FROM t WHERE a IS b;',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(IsExpr::class, $where);
                \assert($where instanceof IsExpr);
                self::assertSame(IsMode::Is, $where->mode);
                \assert($where->right !== null);
                self::assertSame('b', self::assertName($where->right)->text);
            },
        ];
        yield 'select where between and boolean' => [
            'SELECT a FROM t WHERE a BETWEEN 1 AND 2 AND b = 3;',
            static function (StatementInterface $s): void {
                $and = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::And, $and->op);
                self::assertInstanceOf(BetweenExpr::class, $and->left);
                $eq = self::bin($and->right);
                self::assertSame(BinaryOperator::Equal, $eq->op);
            },
        ];
        yield 'select where is precedence' => [
            'SELECT a FROM t WHERE a = 1 IS NULL;',
            static function (StatementInterface $s): void {
                $is = self::single($s)->where;
                self::assertInstanceOf(IsExpr::class, $is);
                \assert($is instanceof IsExpr);
                self::assertSame(IsMode::IsNull, $is->mode);
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($is->left)->op,
                );
            },
        ];
        yield 'select where like' => [
            'SELECT a FROM t WHERE a LIKE \'x%\';',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(LikeExpr::class, $where);
                \assert($where instanceof LikeExpr);
                self::assertFalse($where->not);
                self::assertSame(LikeOp::Like, $where->op);
                self::assertNull($where->escape);
            },
        ];
        yield 'select where not like' => [
            'SELECT a FROM t WHERE a NOT LIKE \'x%\';',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(LikeExpr::class, $where);
                \assert($where instanceof LikeExpr);
                self::assertTrue($where->not);
                self::assertSame(LikeOp::Like, $where->op);
            },
        ];
        yield 'select where glob' => [
            'SELECT a FROM t WHERE a GLOB \'x*\';',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(LikeExpr::class, $where);
                \assert($where instanceof LikeExpr);
                self::assertSame(LikeOp::Glob, $where->op);
            },
        ];
        yield 'select where match' => [
            'SELECT a FROM t WHERE a MATCH \'x\';',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(LikeExpr::class, $where);
                \assert($where instanceof LikeExpr);
                self::assertSame(LikeOp::Match, $where->op);
            },
        ];
        yield 'select where regexp' => [
            'SELECT a FROM t WHERE a REGEXP \'x\';',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(LikeExpr::class, $where);
                \assert($where instanceof LikeExpr);
                self::assertSame(LikeOp::Regexp, $where->op);
            },
        ];
        yield 'select where collate' => [
            'SELECT a FROM t WHERE a COLLATE NOCASE;',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(CollateExpr::class, $where);
                \assert($where instanceof CollateExpr);
                self::assertSame('NOCASE', $where->collation->text);
            },
        ];
        yield 'select where like precedence' => [
            'SELECT a FROM t WHERE a = 1 LIKE b;',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(LikeExpr::class, $where);
                \assert($where instanceof LikeExpr);
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($where->left)->op,
                );
            },
        ];
        yield 'select where like escape' => [
            'SELECT a FROM t WHERE a LIKE \'x%\' ESCAPE \'-\';',
            static function (StatementInterface $s): void {
                $where = self::single($s)->where;
                self::assertInstanceOf(LikeExpr::class, $where);
                \assert($where instanceof LikeExpr);
                self::assertInstanceOf(StringLiteral::class, $where->escape);
                \assert($where->escape instanceof StringLiteral);
                self::assertSame('-', $where->escape->value);
            },
        ];
        yield 'select where add subtract' => [
            'SELECT a FROM t WHERE a + b - c;',
            static function (StatementInterface $s): void {
                $minus = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Minus, $minus->op);
                self::assertSame(
                    BinaryOperator::Plus,
                    self::bin($minus->left)->op,
                );
            },
        ];
        yield 'select where mul div' => [
            'SELECT a FROM t WHERE a * b / c;',
            static function (StatementInterface $s): void {
                $div = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Divide, $div->op);
                self::assertSame(
                    BinaryOperator::Multiply,
                    self::bin($div->left)->op,
                );
            },
        ];
        yield 'select where modulo' => [
            'SELECT a FROM t WHERE a % 2 = 1;',
            static function (StatementInterface $s): void {
                $eq = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Equal, $eq->op);
                $mod = self::bin($eq->left);
                self::assertSame(BinaryOperator::Modulo, $mod->op);
            },
        ];
        yield 'select where precedence' => [
            'SELECT a FROM t WHERE a + b * c;',
            static function (StatementInterface $s): void {
                $plus = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Plus, $plus->op);
                self::assertSame(
                    BinaryOperator::Multiply,
                    self::bin($plus->right)->op,
                );
            },
        ];
        yield 'select where concat' => [
            'SELECT a FROM t WHERE a || b;',
            static function (StatementInterface $s): void {
                $concat = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Concat, $concat->op);
            },
        ];
        yield 'select where bitwise' => [
            'SELECT a FROM t WHERE a & b | c;',
            static function (StatementInterface $s): void {
                $or = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::BitOr, $or->op);
                self::assertSame(
                    BinaryOperator::BitAnd,
                    self::bin($or->left)->op,
                );
            },
        ];
        yield 'select where shift' => [
            'SELECT a FROM t WHERE a << 1;',
            static function (StatementInterface $s): void {
                $shift = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::ShiftLeft, $shift->op);
            },
        ];
        yield 'select where arith in cmp' => [
            'SELECT a FROM t WHERE a = b + c;',
            static function (StatementInterface $s): void {
                $eq = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Equal, $eq->op);
                self::assertSame(
                    BinaryOperator::Plus,
                    self::bin($eq->right)->op,
                );
            },
        ];
        yield 'select where paren group' => [
            'SELECT a FROM t WHERE (a = 1 OR b = 2);',
            static function (StatementInterface $s): void {
                $or = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Or, $or->op);
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($or->left)->op,
                );
            },
        ];
        yield 'select where paren is' => [
            'SELECT a FROM t WHERE (a = 1) IS NULL;',
            static function (StatementInterface $s): void {
                $is = self::single($s)->where;
                self::assertInstanceOf(IsExpr::class, $is);
                \assert($is instanceof IsExpr);
                self::assertSame(IsMode::IsNull, $is->mode);
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($is->left)->op,
                );
            },
        ];
        yield 'select where paren arith' => [
            'SELECT a FROM t WHERE (a + 1) * b = c;',
            static function (StatementInterface $s): void {
                $eq = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Equal, $eq->op);
                $mul = self::bin($eq->left);
                self::assertSame(BinaryOperator::Multiply, $mul->op);
                self::assertSame(
                    BinaryOperator::Plus,
                    self::bin($mul->left)->op,
                );
            },
        ];
        yield 'select where paren nested' => [
            'SELECT a FROM t WHERE ((a)) = 1;',
            static function (StatementInterface $s): void {
                $eq = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Equal, $eq->op);
                self::assertInstanceOf(Name::class, $eq->left);
            },
        ];
        yield 'select where prefix paren' => [
            'SELECT a FROM t WHERE -(a + 1) = -2;',
            static function (StatementInterface $s): void {
                $eq = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Equal, $eq->op);
                self::assertInstanceOf(UnaryExpr::class, $eq->left);
                \assert($eq->left instanceof UnaryExpr);
                self::assertSame(UnaryOperator::Minus, $eq->left->op);
                self::assertSame(
                    BinaryOperator::Plus,
                    self::bin($eq->left->operand)->op,
                );
            },
        ];
        yield 'select where cmp right paren' => [
            'SELECT a FROM t WHERE a = (b + c);',
            static function (StatementInterface $s): void {
                $eq = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Equal, $eq->op);
                self::assertSame(
                    BinaryOperator::Plus,
                    self::bin($eq->right)->op,
                );
            },
        ];
        yield 'select where between paren' => [
            'SELECT a FROM t WHERE a BETWEEN 1 AND (2 + 3);',
            static function (StatementInterface $s): void {
                $between = self::single($s)->where;
                self::assertInstanceOf(BetweenExpr::class, $between);
                \assert($between instanceof BetweenExpr);
                self::assertSame(
                    BinaryOperator::Plus,
                    self::bin($between->high)->op,
                );
            },
        ];
        yield 'select where not paren' => [
            'SELECT a FROM t WHERE NOT (a = 1);',
            static function (StatementInterface $s): void {
                $not = self::single($s)->where;
                self::assertInstanceOf(UnaryExpr::class, $not);
                \assert($not instanceof UnaryExpr);
                self::assertSame(UnaryOperator::Not, $not->op);
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($not->operand)->op,
                );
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
        yield 'star from true table' => [
            'SELECT * FROM TRUE',
            static function (StatementInterface $s): void {
                $item = self::single($s)->items[0];
                self::assertInstanceOf(Star::class, $item->expr);
                self::assertNull($item->starTable);
                self::assertSame(
                    'TRUE',
                    self::from($s)[0]->source->name?->text,
                );
            },
        ];
        yield 'star from false table' => [
            'SELECT * FROM FALSE',
            static function (StatementInterface $s): void {
                $item = self::single($s)->items[0];
                self::assertInstanceOf(Star::class, $item->expr);
                self::assertNull($item->starTable);
                self::assertSame(
                    'FALSE',
                    self::from($s)[0]->source->name?->text,
                );
            },
        ];
        yield 'table alias' => [
            'SELECT a FROM t x',
            static function (StatementInterface $s): void {
                $term = self::from($s)[0];
                self::assertSame('t', $term->source->name?->text);
                self::assertSame('x', $term->alias?->text);
                self::assertFalse($term->alias?->quoted);
            },
        ];
        yield 'table alias with as' => [
            'SELECT a FROM t AS x',
            static function (StatementInterface $s): void {
                $term = self::from($s)[0];
                self::assertSame('t', $term->source->name?->text);
                self::assertSame('x', $term->alias?->text);
            },
        ];
        yield 'table alias multiple items' => [
            'SELECT a, b FROM t x',
            static function (StatementInterface $s): void {
                self::assertCount(2, self::single($s)->items);
                $term = self::from($s)[0];
                self::assertSame('t', $term->source->name?->text);
                self::assertSame('x', $term->alias?->text);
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
        yield 'keyword aliases' => [
            'SELECT 1 AS cast, 2 AS raise, 3 AS current_date FROM t',
            static function (StatementInterface $s): void {
                $items = self::single($s)->items;
                self::assertSame('cast', $items[0]->alias?->text);
                self::assertSame('raise', $items[1]->alias?->text);
                self::assertSame('current_date', $items[2]->alias?->text);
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
        yield 'limit without from' => [
            'SELECT 1 LIMIT 2',
            static function (StatementInterface $s): void {
                $one = self::single($s);
                self::assertCount(0, $one->from);
                self::assertSame(
                    '2',
                    self::lit(
                        $one->limit?->count,
                        IntegerLiteral::class,
                    )->value,
                );
            },
        ];
        yield 'limit after table alias' => [
            'SELECT * FROM t AS x LIMIT 1',
            static function (StatementInterface $s): void {
                self::assertSame('x', self::from($s)[0]->alias?->text);
                self::assertNotNull(self::single($s)->limit);
            },
        ];
        yield 'limit after distinct' => [
            'SELECT DISTINCT a FROM t LIMIT 1',
            static function (StatementInterface $s): void {
                $one = self::single($s);
                self::assertSame(Distinct::Distinct, $one->distinct);
                self::assertNotNull($one->limit);
            },
        ];
        yield 'limit trailing semicolon' => [
            'SELECT a FROM t LIMIT 5;',
            static function (StatementInterface $s): void {
                self::assertSame(
                    '5',
                    self::lit(
                        self::single($s)->limit?->count,
                        IntegerLiteral::class,
                    )->value,
                );
            },
        ];
        yield 'limit offset trailing semicolon' => [
            'SELECT a FROM t LIMIT 5 OFFSET 3;',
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
        yield 'limit real literal' => [
            'SELECT a FROM t LIMIT 1.5',
            static function (StatementInterface $s): void {
                self::assertSame(
                    '1.5',
                    self::lit(
                        self::single($s)->limit?->count,
                        FloatLiteral::class,
                    )->value,
                );
            },
        ];
        yield 'limit parameter numbering' => [
            'SELECT a FROM t LIMIT ? OFFSET :n',
            static function (StatementInterface $s): void {
                $limit = self::single($s)->limit;
                $count = self::lit($limit?->count, Parameter::class);
                self::assertSame('?', $count->prefix);
                self::assertSame(1, $count->index);
                $offset = self::lit($limit?->offset, Parameter::class);
                self::assertSame('n', $offset->name);
                self::assertSame(2, $offset->index);
            },
        ];
        yield 'limit indexed parameter numbering' => [
            'SELECT a FROM t LIMIT ?7 OFFSET ?',
            static function (StatementInterface $s): void {
                $limit = self::single($s)->limit;
                self::assertSame(
                    7,
                    self::lit($limit?->count, Parameter::class)->index,
                );
                self::assertSame(
                    8,
                    self::lit($limit?->offset, Parameter::class)->index,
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
        yield 'boolean values' => [
            'SELECT true, false FROM t',
            static function (StatementInterface $s): void {
                $exprs = self::exprs($s);
                self::assertSame(
                    '1',
                    self::lit($exprs[0], IntegerLiteral::class)->value,
                );
                self::assertSame(
                    '0',
                    self::lit($exprs[1], IntegerLiteral::class)->value,
                );
            },
        ];
        yield 'date functions' => [
            "SELECT datetime('now'), julianday('now'), date('now'), time('now'), strftime('%Y-%m-%d', 'now') FROM t",
            static function (StatementInterface $s): void {
                $exprs = self::exprs($s);
                self::assertCount(5, $exprs);
                self::assertSame(
                    'datetime',
                    self::lit($exprs[0], Call::class)->name->text,
                );
                self::assertSame(
                    'now',
                    self::lit(
                        self::lit($exprs[0], Call::class)->args[0],
                        StringLiteral::class,
                    )->value,
                );
                self::assertSame(
                    '%Y-%m-%d',
                    self::lit(
                        self::lit($exprs[4], Call::class)->args[0],
                        StringLiteral::class,
                    )->value,
                );
            },
        ];
        yield 'math functions' => [
            'SELECT abs(-42), round(3.14159, 2), max(10, 20, 5), min(10, 20, 5), random(), randomblob(16), changes(), last_insert_rowid(), sqlite_version() FROM t',
            static function (StatementInterface $s): void {
                $exprs = self::exprs($s);
                self::assertCount(9, $exprs);
                $abs = self::lit($exprs[0], Call::class);
                self::assertSame('abs', $abs->name->text);
                self::assertInstanceOf(UnaryExpr::class, $abs->args[0]);
                self::assertCount(2, self::lit($exprs[1], Call::class)->args);
                self::assertCount(3, self::lit($exprs[2], Call::class)->args);
                self::assertSame([], self::lit($exprs[4], Call::class)->args);
            },
        ];
        yield 'string functions' => [
            'SELECT length(\'hello\'), lower(\'HELLO\'), upper(\'hello\'), trim(\'   hello   \'), ltrim(\'   hello\'), rtrim(\'hello   \'), substr(\'hello\', 2, 3), replace(\'hello\', \'l\', \'x\'), instr(\'hello\', \'ll\'), \'hello\' || \' \' || \'world\' FROM t',
            static function (StatementInterface $s): void {
                $exprs = self::exprs($s);
                self::assertCount(10, $exprs);
                self::assertSame(
                    'length',
                    self::lit($exprs[0], Call::class)->name->text,
                );
                self::assertCount(3, self::lit($exprs[6], Call::class)->args);
                self::assertSame(
                    'replace',
                    self::lit($exprs[7], Call::class)->name->text,
                );
                $concat = self::bin($exprs[9]);
                self::assertSame(BinaryOperator::Concat, $concat->op);
                self::assertInstanceOf(BinaryExpr::class, $concat->left);
                self::assertInstanceOf(StringLiteral::class, $concat->right);
            },
        ];
        yield 'null functions' => [
            'SELECT coalesce(a, b, c), nullif(a, b), ifnull(a, b), iif(cond, a, b), typeof(v), quote(v), hex(v) FROM t',
            static function (StatementInterface $s): void {
                $exprs = self::exprs($s);
                self::assertCount(7, $exprs);
                self::assertCount(3, self::lit($exprs[0], Call::class)->args);
                self::assertCount(3, self::lit($exprs[3], Call::class)->args);
                self::assertSame(
                    'typeof',
                    self::lit($exprs[4], Call::class)->name->text,
                );
            },
        ];
        yield 'aggregate functions' => [
            'SELECT count(*), sum(amount), avg(amount), min(amount), max(amount), group_concat(name) FROM t',
            static function (StatementInterface $s): void {
                $exprs = self::exprs($s);
                self::assertCount(6, $exprs);
                $count = self::lit($exprs[0], Call::class);
                self::assertTrue($count->star);
                self::assertSame([], $count->args);
                foreach (\array_slice($exprs, 1) as $expr) {
                    self::assertCount(1, self::lit($expr, Call::class)->args);
                }
            },
        ];
        yield 'window functions' => [
            'SELECT row_number() OVER (), rank() OVER w, dense_rank() OVER w, lag(a, 1) OVER w, lead(a, 1) OVER w, first_value(a) OVER w, last_value(a) OVER w FROM t WINDOW w AS (PARTITION BY a)',
            static function (StatementInterface $s): void {
                $exprs = self::exprs($s);
                self::assertCount(7, $exprs);
                $first = self::lit($exprs[0], Call::class);
                self::assertSame('row_number', $first->name->text);
                self::assertNotNull($first->window);
                self::assertNull($first->window->name);
                self::assertNotNull($first->window->spec);
                self::assertSame(
                    'w',
                    self::lit($exprs[1], Call::class)->window?->name?->text,
                );
                self::assertCount(2, self::lit($exprs[3], Call::class)->args);
            },
        ];
        yield 'json functions' => [
            "SELECT json(a), json_extract(a, 'b'), json_array(1, 2), json_object('k', v) FROM t",
            static function (StatementInterface $s): void {
                $exprs = self::exprs($s);
                self::assertCount(4, $exprs);
                self::assertCount(2, self::lit($exprs[1], Call::class)->args);
                self::assertSame(
                    'k',
                    self::lit(
                        self::lit($exprs[3], Call::class)->args[0],
                        StringLiteral::class,
                    )->value,
                );
            },
        ];
        yield 'keyword function names' => [
            'SELECT begin(1), end(1), row(1) FROM t',
            static function (StatementInterface $s): void {
                $exprs = self::exprs($s);
                self::assertCount(3, $exprs);
                self::assertSame(
                    'begin',
                    self::lit($exprs[0], Call::class)->name->text,
                );
                self::assertSame(
                    'end',
                    self::lit($exprs[1], Call::class)->name->text,
                );
                self::assertSame(
                    'row',
                    self::lit($exprs[2], Call::class)->name->text,
                );
            },
        ];
        yield 'nested function call' => [
            'SELECT f(g(1)) FROM t',
            static function (StatementInterface $s): void {
                $outer = self::lit(self::exprs($s)[0], Call::class);
                self::assertSame('f', $outer->name->text);
                self::assertCount(1, $outer->args);
                $inner = self::lit($outer->args[0], Call::class);
                self::assertSame('g', $inner->name->text);
                self::assertCount(1, $inner->args);
            },
        ];
        yield 'grouped call argument' => [
            'SELECT f((1)) FROM t',
            static function (StatementInterface $s): void {
                $call = self::lit(self::exprs($s)[0], Call::class);
                self::assertCount(1, $call->args);
                self::assertInstanceOf(IntegerLiteral::class, $call->args[0]);
            },
        ];
        yield 'function call alias' => [
            'SELECT f(a) x FROM t',
            static function (StatementInterface $s): void {
                $item = self::single($s)->items[0];
                self::assertInstanceOf(Call::class, $item->expr);
                self::assertSame('x', $item->alias?->text);
            },
        ];
        yield 'function call in where' => [
            'SELECT a FROM t WHERE f(a) = 1',
            static function (StatementInterface $s): void {
                $cmp = self::bin(self::single($s)->where);
                self::assertSame(BinaryOperator::Equal, $cmp->op);
                self::assertInstanceOf(Call::class, $cmp->left);
            },
        ];
        yield 'aggregate sort order' => [
            'SELECT avg(x ORDER BY y DESC NULLS LAST, z ASC NULLS FIRST) FROM t',
            static function (StatementInterface $s): void {
                $call = self::lit(self::exprs($s)[0], Call::class);
                self::assertCount(1, $call->args);
                self::assertCount(2, $call->orderBy);

                $first = $call->orderBy[0];
                self::assertInstanceOf(SortItem::class, $first);
                \assert($first instanceof SortItem);
                self::assertSame(SortOrder::Desc, $first->order);
                self::assertSame(SortNulls::Last, $first->nulls);

                $second = $call->orderBy[1];
                self::assertInstanceOf(SortItem::class, $second);
                \assert($second instanceof SortItem);
                self::assertSame(SortOrder::Asc, $second->order);
                self::assertSame(SortNulls::First, $second->nulls);
            },
        ];
        yield 'aggregate sort without argument' => [
            'SELECT f(ORDER BY y) FROM t',
            static function (StatementInterface $s): void {
                $call = self::lit(self::exprs($s)[0], Call::class);
                self::assertSame([], $call->args);
                self::assertCount(1, $call->orderBy);
            },
        ];
        yield 'suffixed sort item' => [
            'SELECT avg(x ORDER BY y DESC) FROM t',
            static function (StatementInterface $s): void {
                $call = self::lit(self::exprs($s)[0], Call::class);
                self::assertCount(1, $call->orderBy);

                $first = $call->orderBy[0];
                self::assertInstanceOf(SortItem::class, $first);
                \assert($first instanceof SortItem);
                self::assertSame(SortOrder::Desc, $first->order);
            },
        ];
        yield 'filter and over' => [
            'SELECT sum(x) FILTER (WHERE x > 0) OVER w FROM t WINDOW w AS (PARTITION BY a)',
            static function (StatementInterface $s): void {
                $expr = self::single($s)->items[0]->expr;
                self::assertInstanceOf(Call::class, $expr);
                $call = $expr;
                self::assertInstanceOf(BinaryExpr::class, $call->filter);
                self::assertSame('w', $call->window?->name?->text);
            },
        ];
        yield 'filter without over' => [
            'SELECT sum(x) FILTER (WHERE x > 0) FROM t',
            static function (StatementInterface $s): void {
                $call = self::lit(
                    self::single($s)->items[0]->expr,
                    Call::class,
                );
                self::assertNotNull($call->filter);
                self::assertNull($call->window);
            },
        ];
        yield 'over empty spec' => [
            'SELECT sum(x) OVER () FROM t',
            static function (StatementInterface $s): void {
                $call = self::lit(
                    self::single($s)->items[0]->expr,
                    Call::class,
                );
                self::assertNotNull($call->window);
                self::assertNull($call->window->name);
                $spec = $call->window->spec;
                self::assertNotNull($spec);
                self::assertCount(0, $spec->partitionBy);
                self::assertCount(0, $spec->orderBy);
                self::assertNull($spec->frame);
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
                self::assertInstanceOf(Name::class, $case->operand);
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
        yield 'comma join three terms' => [
            'SELECT * FROM a, b, c',
            static function (StatementInterface $s): void {
                $from = self::from($s);
                self::assertCount(3, $from);
                self::assertNull($from[0]->join);
                self::assertSame(JoinType::Comma, $from[1]->join?->type);
                self::assertSame(JoinType::Comma, $from[2]->join?->type);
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
                $exprs = self::exprs($s);

                // OVER is context-sensitive: in a plain column
                // position the lexer demotes it to an identifier.
                self::assertSame(
                    'over',
                    self::lit($exprs[0], Name::class)->text,
                );

                foreach ([
                    'like',
                    'match',
                    'current',
                    'row',
                ] as $i => $expected) {
                    self::assertSame(
                        $expected,
                        self::lit($exprs[$i + 1], Name::class)->text,
                        "column {$expected}",
                    );
                }
            },
        ];
        yield 'keyword column names' => [
            'CREATE TABLE t9 (cast INT, replace INT);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                self::assertSame('cast', $body->columns[0]->name->text);
                self::assertSame('replace', $body->columns[1]->name->text);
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
        yield 'keyword table name' => [
            'SELECT * FROM replace;',
            static function (StatementInterface $s): void {
                self::assertSame(
                    'replace',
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
        yield 'current time values' => [
            'SELECT CURRENT_DATE, CURRENT_TIME, CURRENT_TIMESTAMP FROM t',
            static function (StatementInterface $s): void {
                $items = self::single($s)->items;
                self::assertSame(
                    CurrentTimeKind::Date,
                    self::lit($items[0]->expr, CurrentTime::class)->kind,
                );
                self::assertSame(
                    CurrentTimeKind::Time,
                    self::lit($items[1]->expr, CurrentTime::class)->kind,
                );
                self::assertSame(
                    CurrentTimeKind::Timestamp,
                    self::lit($items[2]->expr, CurrentTime::class)->kind,
                );
            },
        ];
        yield 'quoted identifier forms' => [
            'SELECT "a b", `c` d FROM [tab] AS \'q\'',
            static function (StatementInterface $s): void {
                $items = self::single($s)->items;
                $name = self::lit($items[0]->expr, Name::class);
                self::assertSame('a b', $name->text);
                self::assertTrue($name->quoted);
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
            "INSERT INTO t (a, b) VALUES (1, 'a')",
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertSame('t', $ins->table->text);
                self::assertNull($ins->db);
                self::assertNull($ins->alias);
                self::assertCount(0, $ins->ctes);
                self::assertNull($ins->policy);
                self::assertCount(2, $ins->columns);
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
                self::assertCount(0, $ins->returning);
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
                self::assertCount(0, $ins->columns);
                self::assertInstanceOf(DefaultValues::class, $ins->source);
                self::assertSame([], $ins->upserts);
                self::assertCount(0, $ins->returning);
            },
        ];
        yield 'insert or replace policy' => [
            'INSERT OR REPLACE INTO t (a) VALUES (1)',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertInstanceOf(ConflictPolicy::class, $ins->policy);
                $policy = $ins->policy;
                self::assertSame(ConflictPolicyKind::Replace, $policy->kind);
            },
        ];
        yield 'insert or ignore policy' => [
            'INSERT OR IGNORE INTO t (a) VALUES (1)',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertInstanceOf(ConflictPolicy::class, $ins->policy);
                $policy = $ins->policy;
                self::assertSame(ConflictPolicyKind::Ignore, $policy->kind);
            },
        ];
        yield 'replace statement sets policy' => [
            'REPLACE INTO t (a) VALUES (1)',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertInstanceOf(ConflictPolicy::class, $ins->policy);
                $policy = $ins->policy;
                self::assertSame(ConflictPolicyKind::Replace, $policy->kind);
            },
        ];
        yield 'insert with cte' => [
            'WITH c AS (SELECT 1 AS v) INSERT INTO t (a) SELECT v FROM c',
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
                $column = self::lit($target[0]->expr, Name::class);
                self::assertSame('a', $column->text);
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
            'INSERT INTO t (a) VALUES (1) ON CONFLICT DO UPDATE SET a = 2 WHERE a < 3',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertCount(1, $ins->upserts);
                $upsert = $ins->upserts[0];
                self::assertCount(0, $upsert->target);
                self::assertInstanceOf(DoUpdate::class, $upsert->action);
                $action = $upsert->action;
                self::assertInstanceOf(BinaryExpr::class, $action->where);
                $where = $action->where;
                self::assertSame(BinaryOperator::Less, $where->op);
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
            'INSERT INTO t (a) VALUES (1), (2), (3)',
            static function (StatementInterface $s): void {
                $ins = self::assertInsert($s);
                self::assertInstanceOf(ValuesSource::class, $ins->source);
                $source = $ins->source;
                self::assertCount(3, $source->rows);
                self::assertCount(1, $source->rows[1]);
            },
        ];
        yield 'insert or rollback policy' => [
            'INSERT OR ROLLBACK INTO t (a) VALUES (1)',
            static function (StatementInterface $s): void {
                $policy = self::assertInsert($s)->policy;
                self::assertInstanceOf(ConflictPolicy::class, $policy);
                self::assertSame(ConflictPolicyKind::Rollback, $policy->kind);
            },
        ];
        yield 'insert or abort policy' => [
            'INSERT OR ABORT INTO t (a) VALUES (1)',
            static function (StatementInterface $s): void {
                $policy = self::assertInsert($s)->policy;
                self::assertInstanceOf(ConflictPolicy::class, $policy);
                self::assertSame(ConflictPolicyKind::Abort, $policy->kind);
            },
        ];
        yield 'insert or fail policy' => [
            'INSERT OR FAIL INTO t (a) VALUES (1)',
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
                . ' INSERT INTO t (a) SELECT v FROM c',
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
                self::assertSame(BinaryOperator::Plus, $sum->op);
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
                self::assertSame(BinaryOperator::Greater, $where->op);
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
                self::assertCount(0, $upd->from);
                self::assertNull($upd->where);
                self::assertCount(0, $upd->returning);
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
                self::assertSame(
                    BinaryOperator::Plus,
                    self::bin($upd->sets[2]->value)->op,
                );
            },
        ];
        yield 'update where' => [
            'UPDATE t SET a = 1 WHERE a < 5',
            static function (StatementInterface $s): void {
                $upd = self::assertUpdate($s);
                self::assertSame(
                    BinaryOperator::Less,
                    self::bin($upd->where)->op,
                );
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
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($upd->where)->op,
                );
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
        yield 'update or fail' => [
            'UPDATE OR FAIL t SET a = 1',
            static function (StatementInterface $s): void {
                $policy = self::assertUpdate($s)->policy;
                self::assertInstanceOf(ConflictPolicy::class, $policy);
                self::assertSame(ConflictPolicyKind::Fail, $policy->kind);
            },
        ];
        yield 'update or ignore' => [
            'UPDATE OR IGNORE t SET a = 1',
            static function (StatementInterface $s): void {
                $policy = self::assertUpdate($s)->policy;
                self::assertInstanceOf(ConflictPolicy::class, $policy);
                self::assertSame(ConflictPolicyKind::Ignore, $policy->kind);
            },
        ];
        yield 'update or replace' => [
            'UPDATE OR REPLACE t SET a = 1',
            static function (StatementInterface $s): void {
                $policy = self::assertUpdate($s)->policy;
                self::assertInstanceOf(ConflictPolicy::class, $policy);
                self::assertSame(ConflictPolicyKind::Replace, $policy->kind);
            },
        ];
        yield 'update or abort' => [
            'UPDATE OR ABORT t SET a = 1',
            static function (StatementInterface $s): void {
                $policy = self::assertUpdate($s)->policy;
                self::assertInstanceOf(ConflictPolicy::class, $policy);
                self::assertSame(ConflictPolicyKind::Abort, $policy->kind);
            },
        ];
        yield 'update with cte' => [
            'WITH c AS (SELECT 1 AS vv) UPDATE t SET a = vv FROM c',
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
                self::assertCount(0, $del->returning);
            },
        ];
        yield 'delete where' => [
            'DELETE FROM t WHERE a < 5',
            static function (StatementInterface $s): void {
                $del = self::assertDelete($s);
                self::assertSame(
                    BinaryOperator::Less,
                    self::bin($del->where)->op,
                );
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
                $column = self::lit($left, Name::class);
                self::assertSame('a', $column->text);
                self::assertTrue($column->quoted);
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
            'WITH c AS (SELECT id FROM s) DELETE FROM t WHERE a IN (SELECT id FROM c)',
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
                self::assertSame(UnaryOperator::Minus, $minus->op);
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
                self::assertSame(UnaryOperator::Minus, $minus->op);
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
                self::assertSame(UnaryOperator::Plus, $plus->op);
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
        yield 'explain insert' => [
            'EXPLAIN INSERT INTO t (a) VALUES (1);',
            static function (StatementInterface $s): void {
                self::assertInstanceOf(Explain::class, $s);
                self::assertInsert($s->statement);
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

        // --- DDL: create table ---
        yield 'create table' => [
            'CREATE TABLE t (a INT, b TEXT);',
            static function (StatementInterface $s): void {
                $t = self::assertCreateTable($s);
                self::assertNull($t->db);
                self::assertSame('t', $t->name->text);
                self::assertFalse($t->temp);
                self::assertFalse($t->ifNotExists);
                $body = self::tableBody($t);
                self::assertCount(2, $body->columns);
                self::assertCount(0, $body->constraints);
                self::assertSame([], $body->options);
                self::assertSame('a', $body->columns[0]->name->text);
                self::assertSame('INT', $body->columns[0]->type->raw);
                self::assertNull($body->columns[0]->type->precision);
                self::assertNull($body->columns[0]->type->scale);
                self::assertCount(0, $body->columns[0]->constraints);
                self::assertSame('TEXT', $body->columns[1]->type->raw);
            },
        ];
        yield 'create table multi word type' => [
            'CREATE TABLE t (a DOUBLE PRECISION);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                self::assertSame(
                    'DOUBLE PRECISION',
                    $body->columns[0]->type->raw,
                );
                self::assertNull($body->columns[0]->type->precision);
            },
        ];
        yield 'create table type with precision and scale' => [
            'CREATE TABLE t (a DECIMAL(10, 2));',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $type = $body->columns[0]->type;
                self::assertSame('DECIMAL(10, 2)', $type->raw);
                self::assertSame(10, $type->precision);
                self::assertSame(2, $type->scale);
            },
        ];
        yield 'create table column without type' => [
            'CREATE TABLE t (a);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                self::assertSame('', $body->columns[0]->type->raw);
                self::assertNull($body->columns[0]->type->precision);
                self::assertNull($body->columns[0]->type->scale);
            },
        ];
        yield 'create table temp' => [
            'CREATE TEMP TABLE t (a INT);',
            static function (StatementInterface $s): void {
                $t = self::assertCreateTable($s);
                self::assertTrue($t->temp);
                self::assertFalse($t->ifNotExists);
            },
        ];
        yield 'create table temporary' => [
            'CREATE TEMPORARY TABLE t (a INT);',
            static function (StatementInterface $s): void {
                self::assertTrue(self::assertCreateTable($s)->temp);
            },
        ];
        yield 'create table if not exists' => [
            'CREATE TABLE IF NOT EXISTS t (a INT);',
            static function (StatementInterface $s): void {
                self::assertTrue(self::assertCreateTable($s)->ifNotExists);
            },
        ];
        yield 'create table database qualified' => [
            'CREATE TABLE main.t (a INT);',
            static function (StatementInterface $s): void {
                $t = self::assertCreateTable($s);
                self::assertSame('main', $t->db?->text);
                self::assertSame('t', $t->name->text);
            },
        ];
        yield 'create table as select' => [
            'CREATE TABLE t AS SELECT a FROM s;',
            static function (StatementInterface $s): void {
                $t = self::assertCreateTable($s);
                $body = $t->body;
                self::assertInstanceOf(AsSelectBody::class, $body);
                self::assertInstanceOf(Select::class, $body->select);
            },
        ];
        yield 'create table strict' => [
            'CREATE TABLE t (a INT) STRICT;',
            static function (StatementInterface $s): void {
                self::assertSame(
                    ['strict'],
                    self::tableBody(self::assertCreateTable($s))->options,
                );
            },
        ];
        yield 'create table without rowid' => [
            'CREATE TABLE t (a INTEGER PRIMARY KEY) WITHOUT ROWID;',
            static function (StatementInterface $s): void {
                self::assertSame(
                    ['without rowid'],
                    self::tableBody(self::assertCreateTable($s))->options,
                );
            },
        ];
        yield 'create table strict and without rowid' => [
            'CREATE TABLE t (a INTEGER PRIMARY KEY) STRICT, WITHOUT ROWID;',
            static function (StatementInterface $s): void {
                self::assertSame(
                    ['strict', 'without rowid'],
                    self::tableBody(self::assertCreateTable($s))->options,
                );
            },
        ];

        // --- DDL: column constraints ---
        yield 'column constraint default integer' => [
            'CREATE TABLE t (a INT DEFAULT 5);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(DefaultConstraint::class, $c);
                self::assertSame(
                    '5',
                    self::lit($c->value, IntegerLiteral::class)->value,
                );
            },
        ];
        yield 'column constraint default signed' => [
            'CREATE TABLE t (a INT DEFAULT -1);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(DefaultConstraint::class, $c);
                self::assertSame(UnaryOperator::Minus, self::un($c->value)->op);
            },
        ];
        yield 'column constraint default string' => [
            "CREATE TABLE t (a TEXT DEFAULT 'x');",
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(DefaultConstraint::class, $c);
                self::assertSame(
                    'x',
                    self::lit($c->value, StringLiteral::class)->value,
                );
            },
        ];
        yield 'column constraint default bare word' => [
            'CREATE TABLE t (a INT DEFAULT abc);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(DefaultConstraint::class, $c);
                self::assertSame(
                    'abc',
                    self::lit($c->value, StringLiteral::class)->value,
                );
            },
        ];
        yield 'column constraint default true' => [
            'CREATE TABLE t (a INT DEFAULT true);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(DefaultConstraint::class, $c);
                self::assertSame(
                    '1',
                    self::lit($c->value, IntegerLiteral::class)->value,
                );
            },
        ];
        yield 'column constraint default parens' => [
            'CREATE TABLE t (a INT DEFAULT (1 + 1));',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(DefaultConstraint::class, $c);
                self::assertSame(
                    BinaryOperator::Plus,
                    self::bin($c->value)->op,
                );
            },
        ];
        yield 'column constraint null' => [
            'CREATE TABLE t (a INT NULL);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                self::assertInstanceOf(
                    NullConstraint::class,
                    $body->columns[0]->constraints[0],
                );
            },
        ];
        yield 'column constraint not null' => [
            'CREATE TABLE t (a INT NOT NULL);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(NotNullConstraint::class, $c);
                self::assertNull($c->onConflict);
            },
        ];
        yield 'column constraint not null on conflict' => [
            'CREATE TABLE t (a INT NOT NULL ON CONFLICT ROLLBACK);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(NotNullConstraint::class, $c);
                self::assertSame(
                    ConflictPolicyKind::Rollback,
                    $c->onConflict?->kind,
                );
            },
        ];
        yield 'column constraint primary key autoincrement' => [
            'CREATE TABLE t (a INTEGER PRIMARY KEY AUTOINCREMENT);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(PrimaryKeyConstraint::class, $c);
                self::assertFalse($c->desc);
                self::assertNull($c->onConflict);
                self::assertTrue($c->autoincrement);
            },
        ];
        yield 'column constraint primary key desc' => [
            'CREATE TABLE t (a INTEGER PRIMARY KEY DESC);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(PrimaryKeyConstraint::class, $c);
                self::assertTrue($c->desc);
                self::assertFalse($c->autoincrement);
            },
        ];
        yield 'column constraint unique' => [
            'CREATE TABLE t (a INT UNIQUE);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(UniqueConstraint::class, $c);
                self::assertNull($c->onConflict);
            },
        ];
        yield 'column constraint check' => [
            'CREATE TABLE t (a INT CHECK (a > 0));',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(CheckConstraint::class, $c);
                self::assertSame(
                    BinaryOperator::Greater,
                    self::bin($c->expr)->op,
                );
            },
        ];
        yield 'column constraint references' => [
            'CREATE TABLE t (a INT REFERENCES s(id) MATCH FULL ON DELETE CASCADE ON UPDATE SET NULL);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(ForeignKeyColumnConstraint::class, $c);
                self::assertSame('s', $c->table->text);
                self::assertNull($c->db);
                self::assertSame('id', $c->refColumns[0]->text);
                self::assertSame('FULL', $c->match?->text);
                self::assertSame(
                    ForeignKeyActionKind::Cascade,
                    $c->onDelete?->kind,
                );
                self::assertSame(
                    ForeignKeyActionKind::SetNull,
                    $c->onUpdate?->kind,
                );
                self::assertFalse($c->deferrable);
                self::assertFalse($c->initiallyDeferred);
            },
        ];
        yield 'column constraint references on insert ignored' => [
            'CREATE TABLE t (a INT REFERENCES s ON INSERT CASCADE);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(ForeignKeyColumnConstraint::class, $c);
                self::assertCount(0, $c->refColumns);
                self::assertNull($c->onDelete);
                self::assertNull($c->onUpdate);
            },
        ];
        yield 'column constraint references deferrable' => [
            'CREATE TABLE t (a INT REFERENCES s(id) DEFERRABLE INITIALLY DEFERRED);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(ForeignKeyColumnConstraint::class, $c);
                self::assertTrue($c->deferrable);
                self::assertTrue($c->initiallyDeferred);
            },
        ];
        yield 'column constraint collate' => [
            'CREATE TABLE t (a TEXT COLLATE NOCASE);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(CollateConstraint::class, $c);
                self::assertSame('NOCASE', $c->collation->text);
            },
        ];
        yield 'column constraint generated stored' => [
            'CREATE TABLE t (b INT, a INT AS (b + 1) STORED);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[1]->constraints[0];
                self::assertInstanceOf(GeneratedColumnConstraint::class, $c);
                self::assertTrue($c->stored);
                self::assertSame(BinaryOperator::Plus, self::bin($c->expr)->op);
            },
        ];
        yield 'column constraint generated virtual' => [
            'CREATE TABLE t (b INT, a INT AS (b + 1));',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[1]->constraints[0];
                self::assertInstanceOf(GeneratedColumnConstraint::class, $c);
                self::assertFalse($c->stored);
            },
        ];
        yield 'column constraint named' => [
            'CREATE TABLE t (a INT CONSTRAINT uq UNIQUE);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->columns[0]->constraints[0];
                self::assertInstanceOf(ConstraintNamed::class, $c);
                self::assertSame('uq', $c->name->text);
                self::assertInstanceOf(UniqueConstraint::class, $c->constraint);
            },
        ];

        // --- DDL: table constraints ---
        yield 'table constraint primary key' => [
            'CREATE TABLE t (a INT, b INT, PRIMARY KEY (a, b DESC));',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                self::assertCount(2, $body->columns);
                self::assertCount(1, $body->constraints);
                $c = $body->constraints[0];
                self::assertInstanceOf(PrimaryKeyTableConstraint::class, $c);
                self::assertCount(2, $c->columns);
                self::assertNull($c->columns[0]->order);
                self::assertSame(SortOrder::Desc, $c->columns[1]->order);
                self::assertFalse($c->autoincrement);
                self::assertNull($c->onConflict);
            },
        ];
        yield 'table constraint primary key autoincrement' => [
            'CREATE TABLE t (a INTEGER, PRIMARY KEY (a AUTOINCREMENT));',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->constraints[0];
                self::assertInstanceOf(PrimaryKeyTableConstraint::class, $c);
                self::assertTrue($c->autoincrement);
            },
        ];
        yield 'table constraint unique' => [
            'CREATE TABLE t (a INT, b INT, UNIQUE (a, b));',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->constraints[0];
                self::assertInstanceOf(UniqueTableConstraint::class, $c);
                self::assertCount(2, $c->columns);
                self::assertNull($c->onConflict);
            },
        ];
        yield 'table constraint check' => [
            'CREATE TABLE t (a INT, CHECK (a > 0));',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->constraints[0];
                self::assertInstanceOf(CheckTableConstraint::class, $c);
                self::assertSame(
                    BinaryOperator::Greater,
                    self::bin($c->expr)->op,
                );
                self::assertNull($c->onConflict);
            },
        ];
        yield 'table constraint foreign key' => [
            'CREATE TABLE t (x INT, y INT, FOREIGN KEY (x, y) REFERENCES s(i, j) ON DELETE CASCADE);',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->constraints[0];
                self::assertInstanceOf(ForeignKeyTableConstraint::class, $c);
                self::assertSame('x', $c->columns[0]->text);
                self::assertSame('y', $c->columns[1]->text);
                self::assertSame('s', $c->table->text);
                self::assertSame('i', $c->refColumns[0]->text);
                self::assertSame('j', $c->refColumns[1]->text);
                self::assertSame(
                    ForeignKeyActionKind::Cascade,
                    $c->onDelete?->kind,
                );
                self::assertNull($c->onUpdate);
            },
        ];
        yield 'table constraint named' => [
            'CREATE TABLE t (a INT, CONSTRAINT pk PRIMARY KEY (a));',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                $c = $body->constraints[0];
                self::assertInstanceOf(ConstraintNamedTable::class, $c);
                self::assertSame('pk', $c->name->text);
                self::assertInstanceOf(
                    PrimaryKeyTableConstraint::class,
                    $c->constraint,
                );
            },
        ];
        yield 'table constraint optional comma' => [
            'CREATE TABLE t (a INT, b INT, PRIMARY KEY (a) UNIQUE (b));',
            static function (StatementInterface $s): void {
                $body = self::tableBody(self::assertCreateTable($s));
                self::assertCount(2, $body->constraints);
            },
        ];
        yield 'table constraint name only' => [
            'CREATE TABLE t (a INT, CONSTRAINT only_name);',
            static function (StatementInterface $s): void {
                self::assertInstanceOf(CreateTable::class, $s);
            },
        ];

        // --- DDL: create index ---
        yield 'create index' => [
            'CREATE INDEX i ON t (a);',
            static function (StatementInterface $s): void {
                $i = self::assertCreateIndex($s);
                self::assertNull($i->db);
                self::assertSame('i', $i->name->text);
                self::assertFalse($i->unique);
                self::assertFalse($i->ifNotExists);
                self::assertSame('t', $i->table->text);
                self::assertCount(1, $i->columns);
                self::assertNull($i->where);
            },
        ];
        yield 'create index unique' => [
            'CREATE UNIQUE INDEX i ON t (a, b DESC);',
            static function (StatementInterface $s): void {
                $i = self::assertCreateIndex($s);
                self::assertTrue($i->unique);
                self::assertCount(2, $i->columns);
                self::assertSame(SortOrder::Desc, $i->columns[1]->order);
            },
        ];
        yield 'create index if not exists' => [
            'CREATE INDEX IF NOT EXISTS i ON t (a);',
            static function (StatementInterface $s): void {
                self::assertTrue(self::assertCreateIndex($s)->ifNotExists);
            },
        ];
        yield 'create index database qualified' => [
            'CREATE INDEX main.i ON t (a);',
            static function (StatementInterface $s): void {
                $i = self::assertCreateIndex($s);
                self::assertSame('main', $i->db?->text);
                self::assertSame('i', $i->name->text);
            },
        ];
        yield 'create index column collate' => [
            'CREATE INDEX i ON t (a COLLATE NOCASE);',
            static function (StatementInterface $s): void {
                $i = self::assertCreateIndex($s);
                $expr = $i->columns[0]->expr;
                self::assertInstanceOf(CollateExpr::class, $expr);
                self::assertSame('NOCASE', $expr->collation->text);
            },
        ];
        yield 'create index partial' => [
            'CREATE INDEX i ON t (a) WHERE a > 1;',
            static function (StatementInterface $s): void {
                $i = self::assertCreateIndex($s);
                self::assertSame(
                    BinaryOperator::Greater,
                    self::bin($i->where)->op,
                );
            },
        ];

        // --- DDL: create view ---
        yield 'create view' => [
            'CREATE VIEW v AS SELECT a FROM t;',
            static function (StatementInterface $s): void {
                $v = self::assertCreateView($s);
                self::assertNull($v->db);
                self::assertSame('v', $v->name->text);
                self::assertFalse($v->temp);
                self::assertFalse($v->ifNotExists);
                self::assertCount(0, $v->columns);
                self::assertInstanceOf(Select::class, $v->select);
            },
        ];
        yield 'create view temp' => [
            'CREATE TEMP VIEW v AS SELECT 1;',
            static function (StatementInterface $s): void {
                self::assertTrue(self::assertCreateView($s)->temp);
            },
        ];
        yield 'create view if not exists with columns' => [
            'CREATE VIEW IF NOT EXISTS v (a, b) AS SELECT a, b FROM t;',
            static function (StatementInterface $s): void {
                $v = self::assertCreateView($s);
                self::assertTrue($v->ifNotExists);
                self::assertSame('a', $v->columns[0]->text);
                self::assertSame('b', $v->columns[1]->text);
            },
        ];

        // --- DDL: create trigger ---
        yield 'create trigger' => [
            'CREATE TRIGGER trg AFTER INSERT ON t BEGIN UPDATE t SET a = 1; END;',
            static function (StatementInterface $s): void {
                $g = self::assertCreateTrigger($s);
                self::assertNull($g->db);
                self::assertSame('trg', $g->name->text);
                self::assertFalse($g->temp);
                self::assertFalse($g->ifNotExists);
                self::assertSame(TriggerTiming::After, $g->timing);
                self::assertSame(TriggerEventKind::Insert, $g->event->kind);
                self::assertCount(0, $g->event->columns);
                self::assertSame('t', $g->onTable->text);
                self::assertNull($g->onTableDb);
                self::assertTrue($g->forEachRow);
                self::assertNull($g->when);
                self::assertCount(1, $g->body);
                self::assertUpdate($g->body[0]);
            },
        ];
        yield 'create trigger before delete when' => [
            'CREATE TRIGGER trg BEFORE DELETE ON t FOR EACH ROW WHEN old.a = 1 BEGIN DELETE FROM t WHERE id = old.id; END;',
            static function (StatementInterface $s): void {
                $g = self::assertCreateTrigger($s);
                self::assertSame(TriggerTiming::Before, $g->timing);
                self::assertSame(TriggerEventKind::Delete, $g->event->kind);
                self::assertTrue($g->forEachRow);
                self::assertInstanceOf(
                    DotPath::class,
                    self::bin($g->when)->left,
                );
                self::assertCount(1, $g->body);
                self::assertDelete($g->body[0]);
            },
        ];
        yield 'create trigger instead of update of' => [
            'CREATE TRIGGER trg INSTEAD OF UPDATE OF a, b ON v BEGIN SELECT 1; END;',
            static function (StatementInterface $s): void {
                $g = self::assertCreateTrigger($s);
                self::assertSame(TriggerTiming::InsteadOf, $g->timing);
                self::assertSame(TriggerEventKind::Update, $g->event->kind);
                self::assertSame('a', $g->event->columns[0]->text);
                self::assertSame('b', $g->event->columns[1]->text);
                self::assertSame('v', $g->onTable->text);
                self::assertCount(1, $g->body);
                self::assertSelect($g->body[0]);
            },
        ];
        yield 'create trigger no timing' => [
            'CREATE TRIGGER trg INSERT ON t BEGIN SELECT 1; END;',
            static function (StatementInterface $s): void {
                $g = self::assertCreateTrigger($s);
                self::assertNull($g->timing);
                self::assertTrue($g->forEachRow);
            },
        ];
        yield 'create trigger temp if not exists' => [
            'CREATE TEMP TRIGGER IF NOT EXISTS g BEFORE INSERT ON t BEGIN SELECT 1; END;',
            static function (StatementInterface $s): void {
                $g = self::assertCreateTrigger($s);
                self::assertTrue($g->temp);
                self::assertTrue($g->ifNotExists);
            },
        ];
        yield 'create trigger multiple statements' => [
            'CREATE TRIGGER g AFTER INSERT ON t BEGIN UPDATE t SET a = 1; DELETE FROM t WHERE a = 2; END;',
            static function (StatementInterface $s): void {
                $g = self::assertCreateTrigger($s);
                self::assertCount(2, $g->body);
                self::assertUpdate($g->body[0]);
                self::assertDelete($g->body[1]);
            },
        ];
        yield 'create trigger instead of insert' => [
            'CREATE TRIGGER trg INSTEAD OF INSERT ON v BEGIN DELETE FROM o; END;',
            static function (StatementInterface $s): void {
                $g = self::assertCreateTrigger($s);
                self::assertSame(TriggerTiming::InsteadOf, $g->timing);
                self::assertSame(TriggerEventKind::Insert, $g->event->kind);
                self::assertCount(0, $g->event->columns);
                self::assertSame('v', $g->onTable->text);
                self::assertDelete($g->body[0]);
            },
        ];
        yield 'create trigger instead of delete' => [
            'CREATE TRIGGER trg INSTEAD OF DELETE ON v BEGIN INSERT INTO o VALUES (1); END;',
            static function (StatementInterface $s): void {
                $g = self::assertCreateTrigger($s);
                self::assertSame(TriggerTiming::InsteadOf, $g->timing);
                self::assertSame(TriggerEventKind::Delete, $g->event->kind);
                self::assertCount(0, $g->event->columns);
                self::assertInsert($g->body[0]);
            },
        ];
        yield 'create trigger without for each row' => [
            'CREATE TRIGGER trg AFTER UPDATE ON t BEGIN UPDATE t SET a = 1; END;',
            static function (StatementInterface $s): void {
                $g = self::assertCreateTrigger($s);
                self::assertSame(TriggerTiming::After, $g->timing);
                self::assertSame(TriggerEventKind::Update, $g->event->kind);
                self::assertCount(0, $g->event->columns);
                self::assertTrue($g->forEachRow);
                self::assertUpdate($g->body[0]);
            },
        ];

        // --- DDL: create virtual table ---
        yield 'create virtual table' => [
            'CREATE VIRTUAL TABLE v USING fts5(content);',
            static function (StatementInterface $s): void {
                $v = self::assertCreateVirtualTable($s);
                self::assertNull($v->db);
                self::assertSame('v', $v->name->text);
                self::assertFalse($v->temp);
                self::assertFalse($v->ifNotExists);
                self::assertSame('fts5', $v->module->text);
                self::assertCount(1, $v->args);
            },
        ];
        yield 'create virtual table args' => [
            'CREATE VIRTUAL TABLE v USING rtree(id, x, y);',
            static function (StatementInterface $s): void {
                $v = self::assertCreateVirtualTable($s);
                self::assertSame('rtree', $v->module->text);
                self::assertCount(5, $v->args);
            },
        ];
        yield 'create virtual table temp if not exists' => [
            'CREATE TEMP VIRTUAL TABLE IF NOT EXISTS v USING fts5(a);',
            static function (StatementInterface $s): void {
                $v = self::assertCreateVirtualTable($s);
                self::assertTrue($v->temp);
                self::assertTrue($v->ifNotExists);
            },
        ];

        // --- DDL: drop ---
        yield 'drop table' => [
            'DROP TABLE t;',
            static function (StatementInterface $s): void {
                $d = self::assertDrop($s);
                self::assertSame(DropKind::Table, $d->kind);
                self::assertSame('t', $d->name->text);
                self::assertNull($d->db);
                self::assertFalse($d->ifExists);
            },
        ];
        yield 'drop table if exists' => [
            'DROP TABLE IF EXISTS t;',
            static function (StatementInterface $s): void {
                self::assertTrue(self::assertDrop($s)->ifExists);
            },
        ];
        yield 'drop index' => [
            'DROP INDEX i;',
            static function (StatementInterface $s): void {
                self::assertSame(DropKind::Index, self::assertDrop($s)->kind);
            },
        ];
        yield 'drop view' => [
            'DROP VIEW v;',
            static function (StatementInterface $s): void {
                self::assertSame(DropKind::View, self::assertDrop($s)->kind);
            },
        ];
        yield 'drop trigger' => [
            'DROP TRIGGER g;',
            static function (StatementInterface $s): void {
                self::assertSame(DropKind::Trigger, self::assertDrop($s)->kind);
            },
        ];
        yield 'drop index if exists' => [
            'DROP INDEX IF EXISTS i;',
            static function (StatementInterface $s): void {
                $d = self::assertDrop($s);
                self::assertSame(DropKind::Index, $d->kind);
                self::assertTrue($d->ifExists);
            },
        ];
        yield 'drop view if exists' => [
            'DROP VIEW IF EXISTS v;',
            static function (StatementInterface $s): void {
                $d = self::assertDrop($s);
                self::assertSame(DropKind::View, $d->kind);
                self::assertTrue($d->ifExists);
            },
        ];
        yield 'drop trigger if exists' => [
            'DROP TRIGGER IF EXISTS g;',
            static function (StatementInterface $s): void {
                $d = self::assertDrop($s);
                self::assertSame(DropKind::Trigger, $d->kind);
                self::assertTrue($d->ifExists);
            },
        ];
        yield 'drop table database qualified' => [
            'DROP TABLE main.t;',
            static function (StatementInterface $s): void {
                $d = self::assertDrop($s);
                self::assertSame('main', $d->db?->text);
                self::assertSame('t', $d->name->text);
            },
        ];

        // --- DDL: alter table ---
        yield 'alter table rename' => [
            'ALTER TABLE t RENAME TO t3;',
            static function (StatementInterface $s): void {
                $a = self::assertAlterTable($s);
                self::assertSame('t', $a->table->text);
                self::assertNull($a->db);
                self::assertInstanceOf(RenameTableAction::class, $a->action);
                self::assertSame('t3', $a->action->newName->text);
            },
        ];
        yield 'alter table add column' => [
            'ALTER TABLE t ADD COLUMN a INT NOT NULL DEFAULT 1;',
            static function (StatementInterface $s): void {
                $a = self::assertAlterTable($s);
                self::assertInstanceOf(AddColumnAction::class, $a->action);
                $col = $a->action->column;
                self::assertSame('a', $col->name->text);
                self::assertSame('INT', $col->type->raw);
                self::assertInstanceOf(
                    NotNullConstraint::class,
                    $col->constraints[0],
                );
                self::assertInstanceOf(
                    DefaultConstraint::class,
                    $col->constraints[1],
                );
            },
        ];
        yield 'alter table add column without keyword' => [
            'ALTER TABLE t ADD a TEXT;',
            static function (StatementInterface $s): void {
                $a = self::assertAlterTable($s);
                self::assertInstanceOf(AddColumnAction::class, $a->action);
                self::assertSame('TEXT', $a->action->column->type->raw);
            },
        ];
        yield 'alter table drop column' => [
            'ALTER TABLE t DROP COLUMN a;',
            static function (StatementInterface $s): void {
                $a = self::assertAlterTable($s);
                self::assertInstanceOf(DropColumnAction::class, $a->action);
                self::assertSame('a', $a->action->column->text);
            },
        ];
        yield 'alter table drop column without keyword' => [
            'ALTER TABLE t DROP a;',
            static function (StatementInterface $s): void {
                $a = self::assertAlterTable($s);
                self::assertInstanceOf(DropColumnAction::class, $a->action);
                self::assertSame('a', $a->action->column->text);
            },
        ];
        yield 'alter table rename column' => [
            'ALTER TABLE t RENAME COLUMN a TO b;',
            static function (StatementInterface $s): void {
                $a = self::assertAlterTable($s);
                self::assertInstanceOf(RenameColumnAction::class, $a->action);
                self::assertSame('a', $a->action->oldName->text);
                self::assertSame('b', $a->action->newName->text);
            },
        ];
        yield 'alter table drop constraint' => [
            'ALTER TABLE t DROP CONSTRAINT c;',
            static function (StatementInterface $s): void {
                $a = self::assertAlterTable($s);
                self::assertInstanceOf(DropConstraintAction::class, $a->action);
                self::assertSame('c', $a->action->name->text);
            },
        ];
        yield 'alter table alter column drop not null' => [
            'ALTER TABLE t ALTER COLUMN a DROP NOT NULL;',
            static function (StatementInterface $s): void {
                $a = self::assertAlterTable($s);
                self::assertInstanceOf(
                    AlterColumnNullAction::class,
                    $a->action,
                );
                self::assertSame('a', $a->action->column->text);
                self::assertFalse($a->action->notNull);
                self::assertNull($a->action->onConflict);
            },
        ];
        yield 'alter table alter column set not null' => [
            'ALTER TABLE t ALTER COLUMN a SET NOT NULL ON CONFLICT ROLLBACK;',
            static function (StatementInterface $s): void {
                $a = self::assertAlterTable($s);
                self::assertInstanceOf(
                    AlterColumnNullAction::class,
                    $a->action,
                );
                self::assertTrue($a->action->notNull);
                self::assertSame(
                    ConflictPolicyKind::Rollback,
                    $a->action->onConflict?->kind,
                );
            },
        ];
        yield 'alter table add constraint check' => [
            'ALTER TABLE t ADD CONSTRAINT c CHECK (a > 0);',
            static function (StatementInterface $s): void {
                $a = self::assertAlterTable($s);
                self::assertInstanceOf(AddCheckAction::class, $a->action);
                self::assertSame('c', $a->action->name?->text);
                self::assertSame(
                    BinaryOperator::Greater,
                    self::bin($a->action->expr)->op,
                );
                self::assertNull($a->action->onConflict);
            },
        ];
        yield 'alter table add check' => [
            'ALTER TABLE t ADD CHECK (a > 0);',
            static function (StatementInterface $s): void {
                $a = self::assertAlterTable($s);
                self::assertInstanceOf(AddCheckAction::class, $a->action);
                self::assertNull($a->action->name);
            },
        ];
    }

    #[DataProvider('validQueries')]
    public function testQueriesParse(string $sql, Closure $check): void
    {
        $parser = new Parser();
        $check($parser->parse($sql));
    }

    /**
     * @return iterable<string, array{0: string, 1: Closure(AbstractExpr): void}>
     */
    public static function expressions(): iterable
    {
        yield 'precedence: a + b * c' => [
            'a + b * c',
            static function (AbstractExpr $e): void {
                $outer = self::bin($e);
                self::assertSame(BinaryOperator::Plus, $outer->op);
                self::assertSame(
                    BinaryOperator::Multiply,
                    self::bin($outer->right)->op,
                );
            },
        ];
        yield 'precedence: a - b - c left assoc' => [
            'a - b - c',
            static function (AbstractExpr $e): void {
                $outer = self::bin($e);
                self::assertSame(BinaryOperator::Minus, $outer->op);
                self::assertSame(
                    BinaryOperator::Minus,
                    self::bin($outer->left)->op,
                );
            },
        ];
        yield 'precedence: not looser than and' => [
            'NOT a AND b',
            static function (AbstractExpr $e): void {
                $outer = self::bin($e);
                self::assertSame(BinaryOperator::And, $outer->op);
                self::assertSame(
                    UnaryOperator::Not,
                    self::un($outer->left)->op,
                );
            },
        ];
        yield 'precedence: not 1 = 2' => [
            'NOT 1 = 2',
            static function (AbstractExpr $e): void {
                $not = self::un($e);
                self::assertSame(UnaryOperator::Not, $not->op);
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($not->operand)->op,
                );
            },
        ];
        yield 'precedence: or below and' => [
            'a AND b OR c',
            static function (AbstractExpr $e): void {
                $outer = self::bin($e);
                self::assertSame(BinaryOperator::Or, $outer->op);
                self::assertSame(
                    BinaryOperator::And,
                    self::bin($outer->left)->op,
                );
            },
        ];
        yield 'precedence: 2 > 1 AND 3 + 7 < 10' => [
            '2 > 1 AND 3 + 7 < 10',
            static function (AbstractExpr $e): void {
                $outer = self::bin($e);
                self::assertSame(BinaryOperator::And, $outer->op);
                self::assertSame(
                    BinaryOperator::Greater,
                    self::bin($outer->left)->op,
                );
                $right = self::bin($outer->right);
                self::assertSame(BinaryOperator::Less, $right->op);
                self::assertSame(
                    BinaryOperator::Plus,
                    self::bin($right->left)->op,
                );
            },
        ];
        yield 'not null binds at comparison level' => [
            'a = b NOT NULL',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::NotNull, $e->mode);
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($e->left)->op,
                );
            },
        ];
        yield 'not like renders between operand and operator' => [
            'a NOT LIKE b',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                self::assertTrue($e->not);
                self::assertSame(LikeOp::Like, $e->op);
                self::assertSame('a NOT LIKE b', $e->toQuery());
            },
        ];
        yield 'collate left of concat' => [
            'a COLLATE x || b',
            static function (AbstractExpr $e): void {
                self::assertSame(BinaryOperator::Concat, self::bin($e)->op);
                self::assertInstanceOf(CollateExpr::class, self::bin($e)->left);
            },
        ];
        yield 'collate right of concat' => [
            'a || b COLLATE x',
            static function (AbstractExpr $e): void {
                self::assertSame(BinaryOperator::Concat, self::bin($e)->op);
                self::assertInstanceOf(
                    CollateExpr::class,
                    self::bin($e)->right,
                );
            },
        ];
        yield 'precedence: equality looser than comparison' => [
            'a < b AND c = d',
            static function (AbstractExpr $e): void {
                $outer = self::bin($e);
                self::assertSame(BinaryOperator::And, $outer->op);
                self::assertSame(
                    BinaryOperator::Less,
                    self::bin($outer->left)->op,
                );
                self::assertSame(
                    BinaryOperator::Equal,
                    self::bin($outer->right)->op,
                );
            },
        ];
        yield 'precedence: unary minus tighter than concat' => [
            '-1 || 2',
            static function (AbstractExpr $e): void {
                $outer = self::bin($e);
                self::assertSame(BinaryOperator::Concat, $outer->op);
                self::assertSame(
                    UnaryOperator::Minus,
                    self::un($outer->left)->op,
                );
            },
        ];
        yield 'precedence: unary minus tighter than times' => [
            '-a * b',
            static function (AbstractExpr $e): void {
                $outer = self::bin($e);
                self::assertSame(BinaryOperator::Multiply, $outer->op);
                self::assertSame(
                    UnaryOperator::Minus,
                    self::un($outer->left)->op,
                );
            },
        ];
        yield 'precedence: bitwise is one level' => [
            'a & b | c << d',
            static function (AbstractExpr $e): void {
                // & | << >> share one left-associative level, so this
                // nests as ((a & b) | c) << d. Verified against the
                // engine: 12 & 10 | 1 << 2 = 36.
                $outer = self::bin($e);
                self::assertSame(BinaryOperator::ShiftLeft, $outer->op);
                $or = self::bin($outer->left);
                self::assertSame(BinaryOperator::BitOr, $or->op);
                self::assertSame(
                    BinaryOperator::BitAnd,
                    self::bin($or->left)->op,
                );
            },
        ];
        yield 'precedence: concat tighter than arrows' => [
            'a -> b || c ->> d',
            static function (AbstractExpr $e): void {
                $outer = self::bin($e);
                self::assertSame(BinaryOperator::ArrowArrow, $outer->op);
                $inner = self::bin($outer->left);
                self::assertSame(BinaryOperator::Concat, $inner->op);
                self::assertSame(
                    BinaryOperator::Arrow,
                    self::bin($inner->left)->op,
                );
            },
        ];
        yield 'precedence: collate tighter than equality' => [
            "'a' = 'b' COLLATE NOCASE",
            static function (AbstractExpr $e): void {
                $outer = self::bin($e);
                self::assertSame(BinaryOperator::Equal, $outer->op);
                self::assertSame(
                    'NOCASE',
                    self::collate($outer->right)->collation->text,
                );
            },
        ];
        yield 'equality spellings' => [
            'a == b',
            static function (AbstractExpr $e): void {
                self::assertSame(BinaryOperator::Equal, self::bin($e)->op);
            },
        ];
        yield 'not-equality spellings' => [
            'a <> b',
            static function (AbstractExpr $e): void {
                self::assertSame(BinaryOperator::NotEqual, self::bin($e)->op);
            },
        ];
        yield 'like with escape' => [
            'a LIKE b ESCAPE c',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                $like = $e;
                self::assertSame(LikeOp::Like, $like->op);
                self::assertFalse($like->not);
                self::assertInstanceOf(Name::class, $like->escape);
            },
        ];
        yield 'not like' => [
            'a NOT LIKE b',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                $like = $e;
                self::assertSame(LikeOp::Like, $like->op);
                self::assertTrue($like->not);
            },
        ];
        yield 'glob regexp match' => [
            'a GLOB b',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                self::assertSame(LikeOp::Glob, $e->op);
            },
        ];
        yield 'like lowercase' => [
            'a like b',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                self::assertSame(LikeOp::Like, $e->op);
                self::assertFalse($e->not);
            },
        ];
        yield 'not glob' => [
            'a NOT GLOB b',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                self::assertSame(LikeOp::Glob, $e->op);
                self::assertTrue($e->not);
            },
        ];
        yield 'not regexp' => [
            'a NOT REGEXP b',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                self::assertSame(LikeOp::Regexp, $e->op);
                self::assertTrue($e->not);
            },
        ];
        yield 'not match' => [
            'a NOT MATCH b',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                self::assertSame(LikeOp::Match, $e->op);
                self::assertTrue($e->not);
            },
        ];
        yield 'regexp' => [
            'a REGEXP b',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                self::assertSame(LikeOp::Regexp, $e->op);
            },
        ];
        yield 'match' => [
            'a MATCH b',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(LikeExpr::class, $e);
                self::assertSame(LikeOp::Match, $e->op);
            },
        ];
        yield 'is null' => [
            'a IS NULL',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                $is = $e;
                self::assertSame(IsMode::IsNull, $is->mode);
            },
        ];
        yield 'is not null' => [
            'a IS NOT NULL',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::NotNull, $e->mode);
            },
        ];
        yield 'is and is not' => [
            'a IS b',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::Is, $e->mode);
            },
        ];
        yield 'is not' => [
            'a IS NOT b',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::IsNot, $e->mode);
            },
        ];
        yield 'is distinct from' => [
            'a IS DISTINCT FROM b',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::IsNot, $e->mode);
            },
        ];
        yield 'is not distinct from' => [
            'a IS NOT DISTINCT FROM b',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::Is, $e->mode);
            },
        ];
        yield 'isnull and notnull postfix' => [
            'a ISNULL',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::IsNull, $e->mode);
                self::assertNull($e->right);
            },
        ];
        yield 'notnull postfix' => [
            'a NOTNULL',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::NotNull, $e->mode);
            },
        ];
        yield 'not null postfix' => [
            'a NOT NULL',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(IsExpr::class, $e);
                self::assertSame(IsMode::NotNull, $e->mode);
            },
        ];
        yield 'between' => [
            'a BETWEEN 1 AND 2',
            static function (AbstractExpr $e): void {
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
            static function (AbstractExpr $e): void {
                $outer = self::bin($e);
                self::assertSame(BinaryOperator::Or, $outer->op);
                self::assertInstanceOf(BetweenExpr::class, $outer->left);
            },
        ];
        yield 'in list' => [
            'a IN (1, 2, 3)',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(InExpr::class, $e);
                $in = $e;
                self::assertFalse($in->not);
                self::assertInstanceOf(InList::class, $in->rhs);
                self::assertCount(3, $in->rhs->items);
            },
        ];
        yield 'not in empty list' => [
            'a NOT IN ()',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(InExpr::class, $e);
                $in = $e;
                self::assertTrue($in->not);
                self::assertInstanceOf(InList::class, $in->rhs);
                self::assertSame([], $in->rhs->items);
            },
        ];
        yield 'in select' => [
            'a IN (SELECT b FROM c)',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(InExpr::class, $e);
                self::assertInstanceOf(InSelect::class, $e->rhs);
            },
        ];
        yield 'in table' => [
            'a IN t2',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(InExpr::class, $e);
                self::assertInstanceOf(InTable::class, $e->rhs);
                self::assertSame('t2', $e->rhs->name?->text);
            },
        ];
        yield 'in table function' => [
            'a IN generate_series(1, 3)',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(InExpr::class, $e);
                self::assertInstanceOf(InTable::class, $e->rhs);
                self::assertCount(2, $e->rhs->funcArgs);
            },
        ];
        yield 'row value in' => [
            '(a, b) IN ((1, 2), (3, 4))',
            static function (AbstractExpr $e): void {
                self::assertInstanceOf(InExpr::class, $e);
                $in = $e;
                self::assertInstanceOf(Vector::class, $in->expr);
                self::assertInstanceOf(InList::class, $in->rhs);
                self::assertCount(2, $in->rhs->items);
            },
        ];
        yield 'unary plus and bitnot' => [
            '+a',
            static function (AbstractExpr $e): void {
                self::assertSame(UnaryOperator::Plus, self::un($e)->op);
            },
        ];
        yield 'bitnot' => [
            '~a',
            static function (AbstractExpr $e): void {
                self::assertSame(UnaryOperator::BitNot, self::un($e)->op);
            },
        ];
        yield 'arrow operators' => [
            'a -> b',
            static function (AbstractExpr $e): void {
                self::assertSame(BinaryOperator::Arrow, self::bin($e)->op);
            },
        ];
        yield 'parenthesized expression is grouping not vector' => [
            '(a)',
            static function (AbstractExpr $e): void {
                // Grouping parentheses vanish: the expression is the
                // bare column reference, not a one-item Vector.
                self::assertInstanceOf(Name::class, $e);
            },
        ];
    }

    #[DataProvider('expressions')]
    public function testExpressions(string $expr, Closure $check): void
    {
        $parser = new Parser();
        $stmt = $parser->parse("SELECT {$expr} FROM t");
        $check(self::single($stmt)->items[0]->expr);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function invalidQueries(): iterable
    {
        yield 'incomplete select' => ['SELECT'];
        yield 'select where paren stray close' => [
            'SELECT a FROM t WHERE a = 1);',
        ];
        yield 'select where paren stray close semicolon' => [
            'SELECT a FROM t WHERE ((a = 1);',
        ];
        yield 'select where paren dangling' => [
            'SELECT a FROM t WHERE ((a = 1',
        ];
        yield 'bare cast keyword is not a column' => ['SELECT cast FROM t'];
        yield 'star with args in call' => ['SELECT f(*, a) FROM t'];
        yield 'comma after distinct call arg' => [
            'SELECT count(DISTINCT a, b) FROM t',
        ];
        yield 'stray close paren after call' => ['SELECT f(a)) FROM t'];
        yield 'call order by without by' => ['SELECT avg(x ORDER y) FROM t'];
        yield 'call order by without sort' => ['SELECT avg(x ORDER BY) FROM t'];
        yield 'call order by doubled' => [
            'SELECT avg(x ORDER BY y ORDER BY z) FROM t',
        ];
        yield 'call order by trailing comma' => [
            'SELECT avg(x ORDER BY y,) FROM t',
        ];
        yield 'call order by bare nulls' => [
            'SELECT avg(x ORDER BY y NULLS) FROM t',
        ];
        yield 'suffixed call argument' => ['SELECT f(a DESC) FROM t'];
        yield 'call star with order by' => [
            'SELECT count(*) ORDER BY y FROM t',
        ];
        yield 'double number' => ['SELECT 1.2.3 FROM t'];
        yield 'unterminated string' => ["SELECT 'abc FROM t"];
        yield 'dangling exponent' => ['SELECT 1.5e FROM t'];
        yield 'separator in exponent' => ['SELECT 1_0e_5 FROM t'];
        yield 'number followed by ident' => ['SELECT 1x FROM t'];
        yield 'natural join with on clause' => [
            'SELECT * FROM a NATURAL JOIN b ON 1',
        ];
        yield 'group by without expression' => ['SELECT a FROM t GROUP BY'];
        yield 'table alias double' => ['SELECT a FROM t x y'];
        yield 'table alias as dangling' => ['SELECT a FROM t AS'];
        yield 'table alias never-name' => ['SELECT a FROM t AS distinct'];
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
        yield 'create table autoincrement not after pk' => [
            'CREATE TABLE t (a INT AUTOINCREMENT);',
        ];
        yield 'create table options without comma' => [
            'CREATE TABLE t (a INT) STRICT WITHOUT ROWID;',
        ];
        yield 'create table autoincrement outside parens' => [
            'CREATE TABLE t (a INT, PRIMARY KEY (a) AUTOINCREMENT);',
        ];
        yield 'create table generated bad keyword' => [
            'CREATE TABLE t (a INT AS (b) MATERIALIZED);',
        ];
        yield 'create table default two terms' => [
            'CREATE TABLE t (a INT DEFAULT 1+2);',
        ];
        yield 'create view column collate' => [
            'CREATE VIEW v (a COLLATE NOCASE) AS SELECT 1;',
        ];
        yield 'create view without select' => ['CREATE VIEW v AS;'];
        yield 'create index without on' => ['CREATE INDEX i (a);'];
        yield 'create temp index' => ['CREATE TEMP INDEX i ON t (a);'];
        yield 'create virtual table without using' => [
            'CREATE VIRTUAL TABLE v;',
        ];
        yield 'drop without type' => ['DROP t;'];
        yield 'drop virtual table' => ['DROP VIRTUAL TABLE vt;'];
        yield 'trigger body missing final semicolon' => [
            'CREATE TRIGGER g AFTER INSERT ON t BEGIN UPDATE t SET a = 1 END;',
        ];
        yield 'trigger body insert default values' => [
            'CREATE TRIGGER g AFTER INSERT ON t BEGIN INSERT INTO u DEFAULT VALUES; END;',
        ];
        yield 'trigger body indexed by' => [
            'CREATE TRIGGER g AFTER UPDATE ON t BEGIN UPDATE t INDEXED BY i SET a = 1; END;',
        ];
        yield 'alter table set null' => [
            'ALTER TABLE t ALTER COLUMN a SET NULL;',
        ];
        yield 'alter table without action' => ['ALTER TABLE t;'];
        yield 'cast bare column' => ['SELECT cast FROM t;'];
        yield 'case as column name' => ['CREATE TABLE t (case INT);'];
        yield 'two statements' => ['BEGIN; COMMIT'];
        yield 'limit without expression' => ['SELECT a FROM t LIMIT'];
        yield 'limit offset without expression' => [
            'SELECT a FROM t LIMIT 5 OFFSET',
        ];
        yield 'limit comma without expression' => [
            'SELECT a FROM t LIMIT 5,',
        ];
        yield 'offset without limit' => ['SELECT a FROM t OFFSET 5'];
        yield 'limit three expressions' => ['SELECT a FROM t LIMIT 1, 2, 3'];
        yield 'limit comma form then offset' => [
            'SELECT a FROM t LIMIT 1, 2 OFFSET 3',
        ];
        yield 'limit before from' => ['SELECT a LIMIT 1 FROM t'];
        yield 'repeated limit' => ['SELECT a FROM t LIMIT 1 LIMIT 2'];
    }

    #[DataProvider('invalidQueries')]
    public function testInvalidQueries(string $sql): void
    {
        $this->expectException(ParseError::class);
        new Parser()->parse($sql);
    }

    public function testParsesAScriptOfStatements(): void
    {
        $script = new Parser()->parseScript(
            'CREATE TABLE t (a INT); INSERT INTO t (a) VALUES (1); SELECT a FROM t',
        );

        self::assertCount(3, $script);
        self::assertCreateTable($script[0]);
        self::assertInsert($script[1]);
        self::assertSelect($script[2]);
    }

    public function testAScriptSkipsEmptyStatements(): void
    {
        $script = new Parser()->parseScript(';; SELECT 1;; SELECT 2 ;;');

        self::assertCount(2, $script);
    }

    public function testAScriptKeepsATriggerBodyWhole(): void
    {
        // The semicolons inside BEGIN … END terminate the body's own
        // statements, not the CREATE TRIGGER around them.
        $script = new Parser()->parseScript(
            'CREATE TRIGGER g AFTER INSERT ON t BEGIN'
            . ' UPDATE t SET a = 1; DELETE FROM t; END;'
            . ' SELECT 1;',
        );

        self::assertCount(2, $script);
        $trigger = self::assertCreateTrigger($script[0]);
        self::assertCount(2, $trigger->body);
        self::assertSelect($script[1]);
    }

    public function testAnEmptyScriptHasNoStatements(): void
    {
        self::assertSame([], new Parser()->parseScript('  '));
    }

    public function testAScriptRejectsABareExpression(): void
    {
        $this->expectException(ParseError::class);
        new Parser()->parseScript('1 + 1');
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

    private static function assertCreateTable(StatementInterface $s): CreateTable
    {
        self::assertInstanceOf(CreateTable::class, $s);

        return $s;
    }

    private static function assertCreateIndex(StatementInterface $s): CreateIndex
    {
        self::assertInstanceOf(CreateIndex::class, $s);

        return $s;
    }

    private static function assertCreateView(StatementInterface $s): CreateView
    {
        self::assertInstanceOf(CreateView::class, $s);

        return $s;
    }

    private static function assertCreateTrigger(StatementInterface $s): CreateTrigger
    {
        self::assertInstanceOf(CreateTrigger::class, $s);

        return $s;
    }

    private static function assertCreateVirtualTable(StatementInterface $s): CreateVirtualTable
    {
        self::assertInstanceOf(CreateVirtualTable::class, $s);

        return $s;
    }

    private static function assertDrop(StatementInterface $s): Drop
    {
        self::assertInstanceOf(Drop::class, $s);

        return $s;
    }

    private static function assertAlterTable(StatementInterface $s): AlterTable
    {
        self::assertInstanceOf(AlterTable::class, $s);

        return $s;
    }

    private static function tableBody(CreateTable $t): ColumnListBody
    {
        self::assertInstanceOf(ColumnListBody::class, $t->body);

        return $t->body;
    }

    private static function assertName(AbstractExpr $e): Name
    {
        self::assertInstanceOf(Name::class, $e);

        return $e;
    }

    private static function single(AbstractAstNode|StatementInterface $s): SingleSelect
    {
        self::assertInstanceOf(Select::class, $s);
        self::assertInstanceOf(SingleSelect::class, $s->body);

        return $s->body;
    }

    /**
     * @template T of AbstractExpr
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private static function lit(
        ?AbstractAstNode $e,
        string $class,
    ): AbstractExpr {
        self::assertNotNull($e);
        self::assertInstanceOf(AbstractExpr::class, $e);
        self::assertInstanceOf($class, $e);

        return $e;
    }

    private static function bin(?AbstractExpr $e): BinaryExpr
    {
        self::assertNotNull($e);
        self::assertInstanceOf(BinaryExpr::class, $e);

        return $e;
    }

    private static function un(?AbstractExpr $e): UnaryExpr
    {
        self::assertNotNull($e);
        self::assertInstanceOf(UnaryExpr::class, $e);

        return $e;
    }

    private static function collate(?AbstractExpr $e): CollateExpr
    {
        self::assertNotNull($e);
        self::assertInstanceOf(CollateExpr::class, $e);

        return $e;
    }

    /**
     * @return list<AbstractExpr>
     */
    private static function exprs(StatementInterface $s): array
    {
        return array_map(self::exprOf(...), self::single($s)->items);
    }

    private static function exprOf(SelectItem $i): AbstractExpr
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
