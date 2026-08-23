<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class TempToken extends AbstractKeywordToken
{
    protected const array WORDS = ['temp', 'temporary'];
}
