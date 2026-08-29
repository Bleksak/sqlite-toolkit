<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TargetTableHinted extends AbstractTargetTable
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        return $this->endOfTarget($token);
    }
}
