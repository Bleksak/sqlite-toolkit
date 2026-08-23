<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

use Bleksak\SqliteParser\Lexer\Token\TokenInterface;

interface LexerInterface
{
    /** @return iterable<TokenInterface> */
    public function tokens(): iterable;
}
