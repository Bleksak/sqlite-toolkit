<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Detach extends AbstractAstNode implements StatementInterface
{
    public function __construct(
        public readonly Expr $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
