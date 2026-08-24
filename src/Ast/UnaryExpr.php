<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class UnaryExpr extends Expr
{
    public function __construct(
        /** @var '+'|'-'|'~'|'not' */
        public readonly string $op,
        public readonly Expr $operand,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
