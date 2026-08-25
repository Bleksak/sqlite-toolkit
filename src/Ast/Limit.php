<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Limit extends AbstractAstNode
{
    /** Offset from OFFSET or the second of "LIMIT a, b". */
    public function __construct(
        public readonly Expr $count,
        public readonly ?Expr $offset,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
