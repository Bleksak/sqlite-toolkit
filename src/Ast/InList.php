<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class InList extends AbstractAstNode implements InRhsInterface
{
    /**
     * @param list<Expr> $items
     */
    public function __construct(
        public readonly array $items,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
