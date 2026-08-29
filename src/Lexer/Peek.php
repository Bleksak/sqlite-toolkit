<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

/** @api */
final readonly class Peek
{
    /** @param Token::KIND_*|null $kind */
    public function __construct(
        public ?int $kind,
        public int $end,
    ) {}
}
