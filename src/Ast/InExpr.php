<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class InExpr extends Expr
{
    public function __construct(
        /** may be a Vector */
        public readonly Expr $expr,
        public readonly InRhsInterface $rhs,
        public readonly bool $not,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
