<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class FromAliased extends AbstractFromTerm
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        return FromTermTail::next($this, $token) ?? $this->joinOrEnd($token);
    }
}
