<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class RestrictToken extends AbstractKeywordToken
{
    protected const array WORDS = ['restrict'];
}
