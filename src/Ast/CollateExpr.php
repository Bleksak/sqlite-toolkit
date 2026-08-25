<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class CollateExpr extends AbstractExpr
{
    public function __construct(
        public AbstractExpr $expr,
        public Name $collation,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
