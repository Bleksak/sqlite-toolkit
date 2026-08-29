<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class SelectSemicolon extends AbstractCompleteSelect implements
    StatementEndInterface
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        throw ParseError::unexpected($token);
    }
}
