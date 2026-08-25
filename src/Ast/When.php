<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class When extends AbstractAstNode
{
    public function __construct(
        public readonly Expr $cond,
        public readonly Expr $result,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
