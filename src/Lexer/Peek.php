<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Lexer;

final readonly class Peek
{
    /** @param Token::KIND_*|null $kind */
    public function __construct(
        public ?int $kind,
        public int $end,
    ) {}
}
