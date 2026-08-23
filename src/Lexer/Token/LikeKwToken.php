<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer\Token;

final readonly class LikeKwToken extends AbstractKeywordToken
{
    protected const array WORDS = ['glob', 'like', 'regexp'];
}
