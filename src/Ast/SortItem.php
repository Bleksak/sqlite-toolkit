<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class SortItem extends AstNode
{
    public function __construct(
        public readonly Expr $expr,
        /** @var 'asc'|'desc'|null */
        public readonly ?string $order,
        /** @var 'first'|'last'|null */
        public readonly ?string $nulls,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
