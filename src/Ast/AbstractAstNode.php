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

    /**
     * Format this node as multi-line SQL. The node's own lines start at
     * column 0; use the returned text as a block to nest it under a parent
     * clause.
     */
    abstract public function toQuery(string $indent = '    '): string;

    /** Indent every line of $text by one level. */
    final protected function indented(string $text, string $indent): string
    {
        $text = \trim($text);

        return $text === ''
            ? ''
            : $indent . \str_replace("\n", "\n" . $indent, $text);
    }

    /** Render $node (or pass a string through); null renders as empty. */
    final protected function part(
        string|self|null $node,
        string $indent,
    ): string {
        return $node instanceof self ? $node->toQuery($indent) : (string) $node;
    }

    /** ( inner ) — broken across lines when the inner text is. */
    final protected function parens(string $inner, string $indent): string
    {
        return \str_contains($inner, "\n")
            ? "(\n" . $this->indented($inner, $indent) . "\n)"
            : '(' . $inner . ')';
    }
}
