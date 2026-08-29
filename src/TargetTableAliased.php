<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TargetTableAliased extends AbstractTargetTable
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        return (
            TargetTableHint::next(
                $this->host,
                $this->target,
                $token,
            ) ?? $this->endOfTarget($token)
        );
    }
}
