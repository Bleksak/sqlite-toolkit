<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class SelectItem extends AbstractAstNode
{
    /**
     * Three shapes: expr, t.* (starTable), * (both null).
     */
    public function __construct(
        public readonly ?Expr $expr,
        public readonly ?Name $starTable,
        public readonly ?Name $alias,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
