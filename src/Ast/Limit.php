<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Limit extends AbstractAstNode
{
    /** Offset from OFFSET or the second of "LIMIT a, b". */
    public function __construct(
        public AbstractExpr $count,
        public ?AbstractExpr $offset,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
