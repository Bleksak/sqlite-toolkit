<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class IndexedToken extends KeywordToken
{
    protected const array WORDS = ['indexed'];
}
