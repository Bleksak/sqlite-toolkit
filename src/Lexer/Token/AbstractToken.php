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
}
