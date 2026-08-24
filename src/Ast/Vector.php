<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Vector extends Expr
{
    /**
     * @param list<Expr> $items size ≥ 2
     */
    public function __construct(
        public readonly array $items,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
