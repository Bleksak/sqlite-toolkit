<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Parser;

/**
 * Scalar-to-node coercion used by the ::create() factories. Strings are
 * parsed by the parser (never interpolated), so invalid fragments throw a
 * ParseError instead of reaching the output.
 */
final class Coerce
{
    private function __construct() {}

    /**
     * Accepts an enum case, its string value, or its (case-insensitive)
     * case name.
     *
     * @template T of \UnitEnum
     * @param class-string<T> $enum
     *
     * @return T
     */
    public static function enum(
        string|\UnitEnum $value,
        string $enum,
    ): \UnitEnum {
        if ($value instanceof \UnitEnum) {
            /** @var T $value */
            return $value;
        }

        foreach ($enum::cases() as $case) {
            if (
                $case instanceof \BackedEnum
                && \is_string($case->value)
                && $case->value === $value
            ) {
                /** @var T $case */
                return $case;
            }
            if (\strcasecmp($case->name, $value) === 0) {
                /** @var T $case */
                return $case;
            }
        }

        throw new \ValueError("no case in {$enum} for '{$value}'");
    }

    /**
     * @template T of \UnitEnum
     * @param class-string<T> $enum
     *
     * @return T|null
     */
    public static function enumOrNull(
        string|\UnitEnum|null $value,
        string $enum,
    ): ?\UnitEnum {
        return $value === null ? null : self::enum($value, $enum);
    }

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
            default => new Parser()->parseExpression($value),
        };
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
        return (
            $value instanceof Distinct
                ? $value
                : ($value ? Distinct::Distinct : Distinct::None)
        );
    }

    /** @return Distinct|null */
    public static function distinctOrNull(bool|Distinct|null $value): ?Distinct
    {
        return $value === null ? null : self::distinct($value);
    }

    public static function conflictPolicy(string|ConflictPolicy $value): ConflictPolicy
    {
        return $value instanceof ConflictPolicy
            ? $value
            : ConflictPolicy::create(self::enum(
                $value,
                ConflictPolicyKind::class,
            ));
    }

    /** @return ConflictPolicy|null */
    public static function conflictPolicyOrNull(string|ConflictPolicy|null $value): ?ConflictPolicy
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
        return \array_values(\array_map(
            static fn(array $row): array => self::exprs($row),
            $rows,
        ));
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

    public static function statement(string|StatementInterface $value): StatementInterface
    {
        return $value instanceof StatementInterface
            ? $value
            : new Parser()->parseStatement($value);
    }

    /**
     * @param list<string|Name> $values
     * @return list<Name>
     */
    public static function names(array $values): array
    {
        return \array_values(\array_map(
            static fn(string|Name $v): Name => self::name($v),
            $values,
        ));
    }

    /**
     * @param list<string|int|float|AbstractExpr> $values
     *
     * @return list<AbstractExpr>
     */
    public static function exprs(array $values): array
    {
        return \array_values(\array_map(
            static fn(string|int|float|AbstractExpr $v): AbstractExpr => self::expr(
                $v,
            ),
            $values,
        ));
    }

    /**
     * @param list<string|FromTerm> $values
     * @return list<FromTerm>
     */
    public static function fromTerms(array $values): array
    {
        return \array_values(\array_map(
            static fn(string|FromTerm $v): FromTerm => self::fromTerm($v),
            $values,
        ));
    }

    /**
     * @param list<string|int|float|AbstractExpr|SelectItem> $values
     *
     * @return list<SelectItem>
     */
    public static function selectItems(array $values): array
    {
        return \array_values(\array_map(
            static fn(string|int|float|AbstractExpr|SelectItem $v): SelectItem => self::selectItem(
                $v,
            ),
            $values,
        ));
    }

    /**
     * @param list<string|int|float|AbstractExpr|SortItem> $values
     *
     * @return list<SortItem>
     */
    public static function sortItems(array $values): array
    {
        return \array_values(\array_map(
            static fn(string|int|float|AbstractExpr|SortItem $v): SortItem => self::sortItem(
                $v,
            ),
            $values,
        ));
    }

    /**
     * @param list<string|StatementInterface> $values
     *
     * @return list<StatementInterface>
     */
    public static function statements(array $values): array
    {
        return \array_values(\array_map(
            static fn(string|StatementInterface $v): StatementInterface => self::statement(
                $v,
            ),
            $values,
        ));
    }
}
