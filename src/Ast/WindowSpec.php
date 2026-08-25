<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class WindowSpec extends AbstractAstNode
{
    /**
     * @param list<Expr> $partitionBy
     * @param list<SortItem> $orderBy
     */
    public function __construct(
        public readonly ?Name $base,
        public readonly array $partitionBy,
        public readonly array $orderBy,
        public readonly ?Frame $frame,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
