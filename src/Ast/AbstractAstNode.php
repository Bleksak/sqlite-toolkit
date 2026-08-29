<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/** @api */
abstract readonly class AbstractAstNode
{
    /**
     * Declared here for the shape, but promoted again by every node in
     * its own constructor rather than passed up to one here. That is a
     * call saved per node, and a statement is a few dozen nodes.
     */
    public int $start;

    public int $end;

    abstract public function toQuery(string $indent = '    '): string;

    /** @return list<Parameter> */
    public function parameters(): array
    {
        $found = [];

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

    final protected function indented(string $text, string $indent): string
    {
        $text = \trim($text);

        return $text === ''
            ? ''
            : $indent . \str_replace("\n", "\n" . $indent, $text);
    }

    final protected function part(
        string|self|null $node,
        string $indent,
    ): string {
        return $node instanceof self ? $node->toQuery($indent) : (string) $node;
    }

    final protected function parens(string $inner, string $indent): string
    {
        return \str_contains($inner, "\n")
            ? "(\n" . $this->indented($inner, $indent) . "\n)"
            : '(' . $inner . ')';
    }
}
