<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class OrToken extends AbstractKeywordToken
{
    protected const array WORDS = ['or'];
}
