<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Explain extends AstNode implements Statement
{
    public function __construct(
        public readonly bool $queryPlan,
        public readonly Statement $statement,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
