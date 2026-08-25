<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class JoinKeywordToken extends AbstractKeywordToken
{
    protected const array WORDS = [
        'cross',
        'full',
        'inner',
        'left',
        'natural',
        'outer',
        'right',
    ];
}
