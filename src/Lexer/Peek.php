<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;

/**
 * @api What the lexer finds ahead of the cursor without consuming it.
 * Used to settle the words that are keywords in one position only.
 */
final readonly class Peek
{
    public function __construct(
        /**
         * The kind the next token would lex to, or null at the end of
         * the input and for anything that is neither a word nor an
         * opening parenthesis — nothing a context keyword looks for.
         */
        public ?TokenKind $kind,
        /** Offset just past the peeked word, to peek again from. */
        public int $end,
    ) {}
}
