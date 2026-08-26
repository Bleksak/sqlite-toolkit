<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\QueryBuilder;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\BetweenExpr;
use Bleksak\SqliteParser\Ast\BinaryExpr;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\Cast;
use Bleksak\SqliteParser\Ast\Coerce;
use Bleksak\SqliteParser\Ast\CollateExpr;
use Bleksak\SqliteParser\Ast\Enum\BinaryOperator;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Ast\FloatLiteral;
use Bleksak\SqliteParser\Ast\InExpr;
use Bleksak\SqliteParser\Ast\InList;
use Bleksak\SqliteParser\Ast\InSelect;
use Bleksak\SqliteParser\Ast\IntegerLiteral;
use Bleksak\SqliteParser\Ast\IsExpr;
use Bleksak\SqliteParser\Ast\LikeExpr;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\StringLiteral;
use Bleksak\SqliteParser\Ast\UnaryExpr;
use Bleksak\SqliteParser\Ast\WindowSpec;

/**
 * A fluent wrapper around a built expression node.
 *
 * Every method returns a new Expression; the wrapped node is never
 * mutated. String operands are parsed by the project's own parser,
 * never interpolated.
 */
final class Expression
{
    private function __construct(
        public readonly AbstractExpr $expr,
    ) {}

    public static function make(AbstractExpr $expr): self
    {
        return new self($expr);
    }

    /**
     * Unwrap Expressions in a value: Expression → node, everything else
     * untouched. Builders use this before handing values to the AST
     * coercion layer.
     */
    public static function unwrap(mixed $value): mixed
    {
        return $value instanceof self ? $value->expr : $value;
    }

    /**
     * Coerce a scalar, node, or Expression into an expression node.
     * Strings are SQL fragments, parsed by the project's parser.
     */
    public static function of(mixed $value): AbstractExpr
    {
        return match (true) {
            $value instanceof AbstractExpr => $value,
            $value instanceof self => $value->expr,
            \is_int($value) => IntegerLiteral::create($value),
            \is_float($value) => FloatLiteral::create($value),
            \is_string($value) => Coerce::expr($value),
            default => throw new \TypeError(\sprintf(
                'Cannot use %s as an expression: expected a string fragment, number, node, or Expression',
                \get_debug_type($value),
            )),
        };
    }

    /**
     * Coerce an operand: strings become string literals (not fragments).
     */
    public static function literal(mixed $value): AbstractExpr
    {
        return match (true) {
            $value instanceof AbstractExpr => $value,
            $value instanceof self => $value->expr,
            \is_int($value) => IntegerLiteral::create($value),
            \is_float($value) => FloatLiteral::create($value),
            \is_string($value) => StringLiteral::create($value),
            default => throw new \TypeError(\sprintf(
                'Cannot use %s as an operand: expected a string, number, node, or Expression',
                \get_debug_type($value),
            )),
        };
    }

    public function eq(mixed $value): self
    {
        return $this->binary(BinaryOperator::Equal, $value);
    }

    public function ne(mixed $value): self
    {
        return $this->binary(BinaryOperator::NotEqual, $value);
    }

    public function gt(mixed $value): self
    {
        return $this->binary(BinaryOperator::Greater, $value);
    }

    public function ge(mixed $value): self
    {
        return $this->binary(BinaryOperator::GreaterEqual, $value);
    }

    public function lt(mixed $value): self
    {
        return $this->binary(BinaryOperator::Less, $value);
    }

    public function le(mixed $value): self
    {
        return $this->binary(BinaryOperator::LessEqual, $value);
    }

    public function plus(mixed $value): self
    {
        return $this->binary(BinaryOperator::Plus, $value);
    }

    public function minus(mixed $value): self
    {
        return $this->binary(BinaryOperator::Minus, $value);
    }

    public function times(mixed $value): self
    {
        return $this->binary(BinaryOperator::Multiply, $value);
    }

    public function divide(mixed $value): self
    {
        return $this->binary(BinaryOperator::Divide, $value);
    }

    public function modulo(mixed $value): self
    {
        return $this->binary(BinaryOperator::Modulo, $value);
    }

    public function concat(mixed $value): self
    {
        return $this->binary(BinaryOperator::Concat, $value);
    }

    public function and(mixed $value): self
    {
        return $this->binary(BinaryOperator::And, $value);
    }

    public function or(mixed $value): self
    {
        return $this->binary(BinaryOperator::Or, $value);
    }

    public function not(): self
    {
        return self::make(UnaryExpr::create(UnaryOperator::Not, $this->expr));
    }

    /**
     * @param list<string|int|float|AbstractExpr|self>|SelectBuilder|Select $values
     */
    /**
     * @param list<string|int|float|AbstractExpr|self>|SelectBuilder|Select $values
     */
    public function in(array|SelectBuilder|Select $values): self
    {
        if ($values instanceof SelectBuilder) {
            $rhs = InSelect::create(select: $values->toSelect());
        } elseif ($values instanceof Select) {
            $rhs = InSelect::create(select: $values);
        } else {
            /** @var list<string|int|float|AbstractExpr> $list */
            $list = \array_map(self::literal(...), $values);
            $rhs = InList::create(items: $list);
        }

        return self::make(InExpr::create(expr: $this->expr, rhs: $rhs));
    }

    /**
     * @param list<string|int|float|AbstractExpr|self>|SelectBuilder|Select $values
     */
    public function notIn(array|SelectBuilder|Select $values): self
    {
        return $this->in($values)->not();
    }

    public function between(mixed $low, mixed $high, bool $not = false): self
    {
        return self::make(BetweenExpr::create(
            expr: $this->expr,
            low: self::literal($low),
            high: self::literal($high),
            not: $not,
        ));
    }

    public function is(mixed $value = null, IsMode $mode = IsMode::Is): self
    {
        return self::make(IsExpr::create(
            left: $this->expr,
            right: $value === null ? null : self::literal($value),
            mode: $mode,
        ));
    }

    public function isNot(mixed $value): self
    {
        return $this->is($value, IsMode::IsNot);
    }

    public function isNull(): self
    {
        return $this->is(null, IsMode::IsNull);
    }

    public function isNotNull(): self
    {
        return $this->is(null, IsMode::NotNull);
    }

    public function like(mixed $value, mixed $escape = null): self
    {
        return $this->pattern(LikeOp::Like, $value, $escape);
    }

    public function notLike(mixed $value, mixed $escape = null): self
    {
        return $this->pattern(LikeOp::Like, $value, $escape, not: true);
    }

    public function glob(mixed $value, mixed $escape = null): self
    {
        return $this->pattern(LikeOp::Glob, $value, $escape);
    }

    public function regexp(mixed $value, mixed $escape = null): self
    {
        return $this->pattern(LikeOp::Regexp, $value, $escape);
    }

    public function match(mixed $value, mixed $escape = null): self
    {
        return $this->pattern(LikeOp::Match, $value, $escape);
    }

    public function collate(string $name): self
    {
        return self::make(CollateExpr::create(
            expr: $this->expr,
            collation: $name,
        ));
    }

    public function castTo(string $type): self
    {
        return self::make(Cast::create(expr: $this->expr, type: $type));
    }

    /**
     * Alias the expression as a select item: SELECT sum(x) AS total.
     */
    public function as(string $alias): SelectItem
    {
        return SelectItem::create(expr: $this->expr, alias: $alias);
    }

    /**
     * Attach a window to a function-call expression.
     */
    public function over(string|WindowSpec $window): self
    {
        $call = $this->requireCall();

        return self::make(Call::create(
            name: $call->name,
            args: $call->args,
            star: $call->star,
            distinct: $call->distinct,
            orderBy: $call->orderBy,
            filter: $call->filter,
            window: Coerce::window($window),
        ));
    }

    /**
     * Attach a FILTER clause to a function-call expression.
     */
    public function filter(string|AbstractExpr|self $condition): self
    {
        $call = $this->requireCall();

        return self::make(Call::create(
            name: $call->name,
            args: $call->args,
            star: $call->star,
            distinct: $call->distinct,
            orderBy: $call->orderBy,
            filter: self::of($condition),
            window: $call->window,
        ));
    }

    /**
     * @return string the rendered expression
     */
    public function toQuery(string $indent = '    '): string
    {
        return $this->expr->toQuery($indent);
    }

    private function binary(BinaryOperator $op, mixed $value): self
    {
        return self::make(BinaryExpr::create(
            $op,
            $this->expr,
            self::literal($value),
        ));
    }

    private function pattern(
        LikeOp $op,
        mixed $value,
        mixed $escape,
        bool $not = false,
    ): self {
        return self::make(LikeExpr::create(
            left: $this->expr,
            right: self::literal($value),
            op: $op,
            not: $not,
            escape: $escape === null ? null : self::literal($escape),
        ));
    }

    private function requireCall(): Call
    {
        if (!$this->expr instanceof Call) {
            throw new \LogicException(
                'Window and FILTER clauses can only be attached to function calls',
            );
        }

        return $this->expr;
    }
}
