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

    /**
     * The bound parameters written in this node and everything under
     * it, in the order they appear in the source.
     *
     * Every occurrence is returned, not every distinct parameter: a
     * name used twice is one thing to bind and two places in the text,
     * and only the caller knows which of those it wants. Group them by
     * ->index for the first — that is what SQLite binds by, and it is
     * why ":a" twice appears twice with one index between them, while
     * ":a" and "@a" appear with two.
     *
     * A subquery's parameters belong to the statement that contains
     * it, so they are here too.
     *
     * @return list<Parameter>
     */
    public function parameters(): array
    {
        $found = [];

        // Every node holds its children in public properties, so this
        // one walk reaches all of them and a new node type needs no
        // part in it. Parameter answers for itself.
        /** @var mixed $value */
        foreach (\get_object_vars($this) as $value) {
            if ($value instanceof self) {
                foreach ($value->parameters() as $parameter) {
                    $found[] = $parameter;
                }

                continue;
            }

            if (!\is_array($value)) {
                continue;
            }

            /** @var mixed $item */
            foreach ($value as $item) {
                if ($item instanceof self) {
                    foreach ($item->parameters() as $parameter) {
                        $found[] = $parameter;
                    }
                }
            }
        }

        return $found;
    }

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
