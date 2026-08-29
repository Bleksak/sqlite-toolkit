<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TypeNameClosed extends AbstractTypeName
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        return $this->endOfType($token);
    }
}
