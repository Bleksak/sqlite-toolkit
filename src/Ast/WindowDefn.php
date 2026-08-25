<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class WindowDefn extends AbstractAstNode
{
    public function __construct(
        public readonly Name $name,
        public readonly WindowSpec $spec,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
