<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * One token of a virtual table's argument list, kept as written because
 * the grammar says nothing about what a module accepts.
 *
 * This exists so {@see CreateVirtualTable} holds nodes rather than the
 * lexer's tokens, which are mutable: a cached statement hands the same
 * nodes to every caller, and none of them can change what the others
 * see.
 */
final readonly class VirtualTableArgument extends AbstractAstNode
{
    /** @param Token::KIND_* $kind */
    public function __construct(
        public int $kind,
        public string $text,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function of(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): self {
        return new self(kind: $kind, text: $text, start: $start, end: $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->text;
    }
}
