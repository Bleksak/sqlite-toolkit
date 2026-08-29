<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\CachedParser;
use Bleksak\SqliteParser\MemoryAstCache;
use Bleksak\SqliteParser\Parser;
use Bleksak\SqliteParser\ParserInterface;

/**
 * Scalar-to-node coercion used by the ::create() factories. Strings are
 * parsed by the parser (never interpolated), so invalid fragments throw a
 * ParseError instead of reaching the output.
 */
final class Coerce
{
    private function __construct() {}

    public static function name(string|Name $value): Name
    {
        return $value instanceof Name ? $value : Name::create($value);
    }

    /** @return Name|null */
    public static function nameOrNull(string|Name|null $value): ?Name
    {
        return $value === null ? null : self::name($value);
    }

    /**
     * An expression: string (parsed), int, float, or an AbstractExpr node.
     */
    public static function expr(string|int|float|AbstractExpr $value): AbstractExpr
    {
        return match (true) {
            $value instanceof AbstractExpr => $value,
            \is_int($value) => IntegerLiteral::create($value),
            \is_float($value) => FloatLiteral::create($value),
            default => self::exprFromSql($value),
        };
    }

    /**
     * The one node of a fragment. A fragment is a single expression or
     * a single statement; anything else is caller error.
     *
     * @param list<AbstractAstNode> $nodes
     */
    private static function only(array $nodes, string $sql): AbstractAstNode
    {
        if (\count($nodes) !== 1) {
            throw new \InvalidArgumentException(\sprintf(
                'expected one expression or statement, got %d: %s',
                \count($nodes),
                $sql,
            ));
        }

        return $nodes[0];
    }

    /** An expression parsed from its SQL text. */
    private static function exprFromSql(string $sql): AbstractExpr
    {
        $expr = self::only(self::parser()->parse($sql), $sql);

        if (!$expr instanceof AbstractExpr) {
            throw new \InvalidArgumentException(\sprintf(
                'expected an expression, got a %s: %s',
                $expr::class,
                $sql,
            ));
        }

        return $expr;
    }

    /** @return AbstractExpr|null */
    public static function exprOrNull(string|int|float|AbstractExpr|null $value): ?AbstractExpr
    {
        return $value === null ? null : self::expr($value);
    }

    public static function typeName(string|TypeName $value): TypeName
    {
        return $value instanceof TypeName ? $value : TypeName::create($value);
    }

    public static function distinct(bool|Distinct $value): Distinct
    {
        if ($value instanceof Distinct) {
            return $value;
        }

        return $value ? Distinct::Distinct : Distinct::None;
    }

    /** @return Distinct|null */
    public static function distinctOrNull(bool|Distinct|null $value): ?Distinct
    {
        return $value === null ? null : self::distinct($value);
    }

    public static function conflictPolicy(ConflictPolicy|ConflictPolicyKind $value): ConflictPolicy
    {
        if ($value instanceof ConflictPolicy) {
            return $value;
        }

        return ConflictPolicy::create($value);
    }

    /** @return ConflictPolicy|null */
    public static function conflictPolicyOrNull(ConflictPolicy|ConflictPolicyKind|null $value): ?ConflictPolicy
    {
        return $value === null ? null : self::conflictPolicy($value);
    }

    public static function indexHint(string|IndexHint $value): IndexHint
    {
        return $value instanceof IndexHint
            ? $value
            : IndexHint::create(name: self::name($value));
    }

    /** @return IndexHint|null */
    public static function indexHintOrNull(string|IndexHint|null $value): ?IndexHint
    {
        return $value === null ? null : self::indexHint($value);
    }

    public static function fromSource(string|FromSource|Select $value): FromSource
    {
        return match (true) {
            $value instanceof FromSource => $value,
            $value instanceof Select => FromSource::create(select: $value),
            default => FromSource::create(name: self::name($value)),
        };
    }

    /**
     * A window reference: string name, or a WindowSpec/WindowDefn/WindowRef
     * node.
     */
    public static function window(string|WindowSpec|WindowRef $value): WindowRef
    {
        return match (true) {
            $value instanceof WindowRef => $value,
            $value instanceof WindowSpec => WindowRef::create(spec: $value),
            default => WindowRef::create(name: $value),
        };
    }

    /** @return AbstractAstNode|null */
    /** @return WindowRef|null */
    public static function windowOrNull(string|WindowSpec|WindowRef|null $value): ?WindowRef
    {
        return $value === null ? null : self::window($value);
    }

    /**
     * VALUES rows.
     *
     * @param list<list<string|int|float|AbstractExpr>> $rows
     *
     * @return list<list<AbstractExpr>>
     */
    public static function rows(array $rows): array
    {
        return \array_values(\array_map(self::exprs(...), $rows));
    }

    public static function fromTerm(string|FromTerm $value): FromTerm
    {
        return $value instanceof FromTerm
            ? $value
            : FromTerm::create(source: FromSource::create(name: self::name(
                $value,
            )));
    }

    public static function selectItem(string|int|float|AbstractExpr|SelectItem $value): SelectItem
    {
        return $value instanceof SelectItem
            ? $value
            : SelectItem::create(expr: self::expr($value));
    }

    public static function sortItem(string|int|float|AbstractExpr|SortItem $value): SortItem
    {
        return $value instanceof SortItem
            ? $value
            : SortItem::create(expr: self::expr($value));
    }

    public static function statement(string|(AbstractAstNode&StatementInterface) $value): AbstractAstNode&StatementInterface
    {
        if (!\is_string($value)) {
            return $value;
        }

        $statement = self::only(self::parser()->parse($value), $value);

        if (!$statement instanceof StatementInterface) {
            throw new \InvalidArgumentException(\sprintf(
                'expected a statement, got a %s: %s',
                $statement::class,
                $value,
            ));
        }

        return $statement;
    }

    /**
     * @param list<string|Name> $values
     * @return list<Name>
     */
    public static function names(array $values): array
    {
        return \array_values(\array_map(self::name(...), $values));
    }

    /**
     * @param list<string|int|float|AbstractExpr> $values
     *
     * @return list<AbstractExpr>
     */
    public static function exprs(array $values): array
    {
        return \array_values(\array_map(self::expr(...), $values));
    }

    /**
     * @param list<string|FromTerm> $values
     * @return list<FromTerm>
     */
    public static function fromTerms(array $values): array
    {
        return \array_values(\array_map(self::fromTerm(...), $values));
    }

    /**
     * @param list<string|int|float|AbstractExpr|SelectItem> $values
     *
     * @return list<SelectItem>
     */
    public static function selectItems(array $values): array
    {
        return \array_values(\array_map(self::selectItem(...), $values));
    }

    /**
     * @param list<string|int|float|AbstractExpr|SortItem> $values
     *
     * @return list<SortItem>
     */
    public static function sortItems(array $values): array
    {
        return \array_values(\array_map(self::sortItem(...), $values));
    }

    /**
     * @param list<string|(AbstractAstNode&StatementInterface)> $values
     *
     * @return list<AbstractAstNode&StatementInterface>
     */
    public static function statements(array $values): array
    {
        return \array_values(\array_map(self::statement(...), $values));
    }

    /**
     * The parser the coercions use, with a cache in front of it: the
     * fragments a query builder hands over are column names, table
     * names and small conditions, and an application builds the same
     * query shapes over and over.
     */
    private static function parser(): ParserInterface
    {
        static $parser = null;

        return $parser ??= new CachedParser(new Parser(), new MemoryAstCache());
    }
}
