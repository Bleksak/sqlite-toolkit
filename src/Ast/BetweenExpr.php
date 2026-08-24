<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class BetweenExpr extends Expr
{
    public function __construct(
        public readonly Expr $expr,
        public readonly Expr $low,
        public readonly Expr $high,
        public readonly bool $not,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
