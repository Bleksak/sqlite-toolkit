<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class WindowDefn extends AbstractAstNode
{
    public function __construct(
        public Name $name,
        public WindowSpec $spec,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
