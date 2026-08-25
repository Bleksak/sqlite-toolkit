<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class SetItem extends AbstractAstNode
{
    /**
     * @param list<Name> $columns
     */
    public function __construct(
        public array $columns,
        public AbstractExpr $value,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
