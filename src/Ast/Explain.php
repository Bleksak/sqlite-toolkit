<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Explain extends AstNode implements StatementInterface
{
    public function __construct(
        public readonly bool $queryPlan,
        public readonly StatementInterface $statement,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
