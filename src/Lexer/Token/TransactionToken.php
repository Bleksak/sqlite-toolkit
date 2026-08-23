<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class TransactionToken extends AbstractKeywordToken
{
    protected const array WORDS = ['transaction'];
}
