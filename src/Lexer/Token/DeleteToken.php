<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class DeleteToken extends AbstractKeywordToken
{
    protected const array WORDS = ['delete'];
}
