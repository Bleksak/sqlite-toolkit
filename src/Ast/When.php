<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class When extends AbstractAstNode
{
    public function __construct(
        public AbstractExpr $cond,
        public AbstractExpr $result,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
