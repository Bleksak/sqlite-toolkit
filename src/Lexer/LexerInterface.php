<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

/**
 * @api Lexer for SQLite SQL.
 */
interface LexerInterface
{
    /**
     * Yields the tokens of the input lazily, one pull at a time.
     *
     * @return \Generator<int, Token, mixed, mixed>
     */
    public function tokens(): \Generator;
}
