<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class CtimeKwToken extends KeywordToken
{
    protected const array WORDS = [
        'current_date',
        'current_time',
        'current_timestamp',
    ];
}
