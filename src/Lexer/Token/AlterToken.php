<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class AlterToken extends AbstractKeywordToken
{
    protected const array WORDS = ['alter'];
}
