<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

use Bleksak\SqliteParser\Lexer\Token\TokenInterface;

/**
 * @api Lexer for SQLite SQL.
 */
interface LexerInterface
{
    /** @return list<TokenInterface> */
    public function tokens(): array;
}
