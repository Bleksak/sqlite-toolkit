<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * @api Base node: every AST node records its source span.
 */
abstract class AbstractAstNode
{
    public function __construct(
        public readonly int $start,
        public readonly int $end,
    ) {}
}
