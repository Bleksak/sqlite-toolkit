<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class InList extends AbstractAstNode implements InRhsInterface
{
    /**
     * @param list<AbstractExpr> $items
     */
    public function __construct(
        public array $items,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
