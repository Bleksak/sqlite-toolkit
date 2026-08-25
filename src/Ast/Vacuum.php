<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Vacuum extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public ?Name $db,
        public ?AbstractExpr $into,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
