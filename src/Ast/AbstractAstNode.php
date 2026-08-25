<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * @api Base node: every AST node records its source span.
 */
abstract readonly class AbstractAstNode
{
    public function __construct(
        public int $start,
        public int $end,
    ) {}
}
