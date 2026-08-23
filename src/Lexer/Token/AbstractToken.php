<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

abstract readonly class AbstractToken implements TokenInterface
{
    public function __construct(
        public string $text,
        public int $start,
        public int $end,
    ) {}
}
