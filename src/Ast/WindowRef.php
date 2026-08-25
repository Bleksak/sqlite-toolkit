<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class WindowRef extends AbstractAstNode
{
    public function __construct(
        public ?WindowSpec $spec,
        public ?Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
