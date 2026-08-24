<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class CollateExpr extends Expr
{
    public function __construct(
        public readonly Expr $expr,
        public readonly Name $collation,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
