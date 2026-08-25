<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class IndexHint extends AbstractAstNode
{
    public function __construct(
        public readonly bool $notIndexed,
        public readonly ?Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
