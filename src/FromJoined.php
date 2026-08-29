<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

final class FromJoined extends AbstractFromTerm
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        return $this->joinOrEnd($token);
    }
}
