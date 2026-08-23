<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

/**
 * @api Base class for all lexer tokens.
 */
abstract readonly class AbstractToken implements TokenInterface
{
    final public function __construct(
        public string $text,
        public int $start,
        public int $end,
    ) {}

    /**
     * Attempt to lex a token of this type at position $pos.
     *
     * Returns the token (whose end is the new position) or null when this
     * token type does not match at $pos.
     */
    public static function lex(string $sql, int $len, int $pos): ?static
    {
        return null;
    }
}
