<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Vacuum extends AbstractAstNode implements StatementInterface
{
    public function __construct(
        public readonly ?Name $db,
        public readonly ?Expr $into,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
