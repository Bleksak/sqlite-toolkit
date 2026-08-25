<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Vector extends AbstractExpr
{
    /**
     * @param list<AbstractExpr> $items size ≥ 2
     */
    public function __construct(
        public array $items,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
