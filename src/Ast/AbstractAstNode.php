<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

/**
 * @api Base node: every AST node records its source span.
 */
abstract readonly class AbstractAstNode
{
    public function __construct(
        public int $start,
        public int $end,
    ) {}

    /**
     * Render this node as SQL relative to the current nesting level: the
     * node's own line first, each child clause/list item on its own line.
     */
    abstract public function render(SqlFormatter $f): string;

    /** Format this node as a multi-line SQL query (default indent: 4 spaces). */
    public function toQuery(string $indent = '    '): string
    {
        return $this->render(new SqlFormatter($indent));
    }
}
