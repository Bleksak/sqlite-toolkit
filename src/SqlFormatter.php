<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\JoinType;
use Bleksak\SqliteParser\Ast\FromTerm;

/**
 * Formats an AST as multi-line SQL: every child clause/list item gets its own
 * indented line, nested nodes are indented one level deeper.
 */
final class SqlFormatter
{
    public function __construct(
        private string $indent = '    ',
    ) {}

    public function toQuery(AbstractAstNode $node): string
    {
        return $node->render($this);
    }

    /** Indent every line of $text by one level. */
    public function block(string $text): string
    {
        $text = \trim($text);

        return $text === ''
            ? ''
            : $this->indent . \str_replace("\n", "\n" . $this->indent, $text);
    }

    /** Render $node (or pass a string through); null renders as empty. */
    public function part(string|AbstractAstNode|null $node): string
    {
        return $node instanceof AbstractAstNode
            ? $node->render($this)
            : (string) $node;
    }

    /**
     * Items joined by $sep and newlines, without indentation — pass the
     * result to block() when it sits under a keyword line, or to parens(),
     * which indents it itself when broken.
     *
     * @param list<AbstractAstNode> $nodes
     */
    public function list(array $nodes, string $sep = ','): string
    {
        return \implode($sep . "\n", \array_map(
            fn(AbstractAstNode $node): string => $node->render($this),
            $nodes,
        ));
    }

    /**
     * Comma-joined single-line parts (names, simple exprs).
     *
     * @param list<AbstractAstNode> $nodes
     */
    public function inlineList(array $nodes, string $sep = ', '): string
    {
        return \implode($sep, \array_map(
            fn(AbstractAstNode $node): string => $node->render($this),
            $nodes,
        ));
    }

    /** Join parts with a single space, skipping empty ones. */
    public function inline(string|AbstractAstNode|null ...$parts): string
    {
        return \implode(' ', \array_filter(
            \array_map($this->part(...), $parts),
            static fn(string $part): bool => $part !== '',
        ));
    }

    /** ( inner ) — broken across lines when the inner text is. */
    public function parens(
        string|AbstractAstNode|null $inner,
        string $label = '',
    ): string {
        $text = $this->part($inner);
        $open = $label . '(';

        return \str_contains($text, "\n")
            ? $open . "\n" . $this->block($text) . "\n)"
            : $open . $text . ')';
    }

    /** KEYWORD on its own line, child indented below. */
    public function clause(string $keyword, AbstractAstNode $node): string
    {
        return $keyword . "\n" . $this->block($node->render($this));
    }

    /**
     * FROM clause: first term, then one line per join step with the joined
     * term indented below the join keyword.
     *
     * @param list<FromTerm> $terms
     */
    public function from(array $terms): string
    {
        // Join steps are siblings of the FROM term, not nested under it:
        // the JOIN/ON keywords stay at the current level, only the joined
        // term and the ON condition are indented.
        $term = fn(FromTerm $t): string => $this->block($this->inline(
            $t->source,
            $t->alias === null ? '' : 'AS ' . $t->alias->render($this),
            $t->indexHint,
        ));
        $lines = [$term($terms[0])];
        for ($i = 1; $i < \count($terms); $i++) {
            $join = $terms[$i]->join;
            if ($join === null || $join->type === JoinType::Comma) {
                $lines[\count($lines) - 1] .= ',';
                $lines[] = $term($terms[$i]);
                continue;
            }
            $lines[] = $join->keyword();
            $lines[] = $term($terms[$i]);
            if ($join->on !== null) {
                $lines[] = 'ON';
                $lines[] = $this->block($join->on->render($this));
            }
            if ($join->using !== []) {
                $lines[] = 'USING (' . $this->inlineList($join->using) . ')';
            }
        }

        return \implode("\n", $lines);
    }
}
