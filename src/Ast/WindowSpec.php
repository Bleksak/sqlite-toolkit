<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class WindowSpec extends AbstractAstNode
{
    /**
     * @param list<AbstractExpr> $partitionBy
     * @param list<SortItem> $orderBy
     */
    public function __construct(
        public ?Name $base,
        public array $partitionBy,
        public array $orderBy,
        public ?Frame $frame,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
