<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class BinaryExpr extends AbstractExpr
{
    public function __construct(
        /**
         * Raw operator text: 'and' | 'or' | '=' | '!=' | '<' | '>' | '<='
         * | '>=' | '+' | '-' | '*' | '/' | '%' | '||' | '&' | '|' | '<<'
         * | '>>' | '->' | '->>'
         */
        public string $op,
        public AbstractExpr $left,
        public AbstractExpr $right,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
