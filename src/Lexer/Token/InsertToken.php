<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class InsertToken extends AbstractKeywordToken
{
    protected const array WORDS = ['insert'];
}
