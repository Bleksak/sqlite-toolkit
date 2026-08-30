<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Call;
use Bleksak\SqliteToolkit\Ast\Coerce;
use Bleksak\SqliteToolkit\Ast\DotPath;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\StringLiteral;
use Bleksak\SqliteToolkit\QueryBuilder\Expression;

function col(string $name): Expression
{
    return Expression::make(
        \str_contains($name, '.')
            ? DotPath::create($name)
            : Name::create($name),
    );
}

function lit(string $value): Expression
{
    return Expression::make(StringLiteral::create($value));
}

function call(string $name, mixed ...$args): Expression
{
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

function excluded(string $column): Expression
{
    return Expression::make(DotPath::create('excluded.' . $column));
}
