<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class CaseToken extends KeywordToken
{
    protected const array WORDS = ['case'];
}
