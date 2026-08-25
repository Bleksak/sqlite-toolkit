<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class SelectSource extends AbstractAstNode implements
    InsertSourceInterface
{
    public function __construct(
        public Select $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
