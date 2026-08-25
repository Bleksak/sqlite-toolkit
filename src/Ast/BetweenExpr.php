<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class BetweenExpr extends AbstractExpr
{
    public function __construct(
        public AbstractExpr $expr,
        public AbstractExpr $low,
        public AbstractExpr $high,
        public bool $not,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
