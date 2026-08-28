<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A from-term is complete, join condition and all; a join
 * operator or the end of the list is expected.
 */
final class FromJoined extends AbstractFromTerm
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        return $this->joinOrEnd($token);
    }
}
