<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class AddToken extends KeywordToken
{
    protected const array WORDS = ['add'];
}
