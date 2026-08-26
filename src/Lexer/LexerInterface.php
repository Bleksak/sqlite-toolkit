<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

/**
 * @api Lexer for SQLite SQL.
 */
interface LexerInterface
{
    /** @return list<Token> */
    public function tokens(): array;
}
