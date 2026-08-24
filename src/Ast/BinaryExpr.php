<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class BinaryExpr extends Expr
{
    public function __construct(
        /**
         * Raw operator text: 'and' | 'or' | '=' | '!=' | '<' | '>' | '<='
         * | '>=' | '+' | '-' | '*' | '/' | '%' | '||' | '&' | '|' | '<<'
         * | '>>' | '->' | '->>'
         */
        public readonly string $op,
        public readonly Expr $left,
        public readonly Expr $right,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
