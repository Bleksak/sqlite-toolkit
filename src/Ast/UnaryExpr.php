<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class UnaryExpr extends AbstractExpr
{
    public function __construct(
        /** @var '+'|'-'|'~'|'not' */
        public string $op,
        public AbstractExpr $operand,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
