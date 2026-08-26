<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\Coerce;
use Bleksak\SqliteParser\Ast\DotPath;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StringLiteral;
use Bleksak\SqliteParser\QueryBuilder\Expression;

/**
 * A column reference, e.g. col('a') or col('t.a').
 */
function col(string $name): Expression
{
    return Expression::make(
        \str_contains($name, '.')
            ? DotPath::create($name)
            : Name::create($name),
    );
}

/**
 * A string literal.
 */
function lit(string $value): Expression
{
    return Expression::make(StringLiteral::create($value));
}

/**
 * A function call, e.g. call('sum', col('x')).
 *
 * Windows and FILTER attach via the returned Expression:
 * call('sum', col('x'))->over(WindowSpec::create(...))
 */
function call(string $name, mixed ...$args): Expression
{
    // count(*) style: a lone '*' becomes the star form, not an argument.
    $star = \count($args) === 1 && $args[0] === '*';
    $rest = $star ? [] : $args;

    /** @var list<string|int|float|AbstractExpr> $exprs */
    $exprs = \array_map(static fn(mixed $v): mixed => $v instanceof Expression
        ? $v->expr
        : $v, $rest);

    return Expression::make(Call::create(
        name: $name,
        args: Coerce::exprs($exprs),
        star: $star,
    ));
}

/**
 * The EXCLUDED virtual table column, for upsert DO UPDATE clauses.
 */
function excluded(string $column): Expression
{
    return Expression::make(DotPath::create('excluded.' . $column));
}
