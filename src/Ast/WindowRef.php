<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class WindowRef extends AbstractAstNode
{
    public function __construct(
        public readonly ?WindowSpec $spec,
        public readonly ?Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
