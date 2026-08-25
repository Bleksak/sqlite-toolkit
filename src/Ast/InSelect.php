<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class InSelect extends AbstractAstNode implements InRhsInterface
{
    public function __construct(
        public readonly Select $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
