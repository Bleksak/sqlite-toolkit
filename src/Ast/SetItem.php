<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class SetItem extends AbstractAstNode
{
    /**
     * @param list<Name> $columns
     */
    public function __construct(
        public readonly array $columns,
        public readonly Expr $value,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
