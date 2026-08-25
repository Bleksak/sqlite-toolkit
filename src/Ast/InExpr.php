<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class InExpr extends AbstractExpr
{
    public function __construct(
        /** may be a Vector */
        public AbstractExpr $expr,
        public InRhsInterface $rhs,
        public bool $not,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
