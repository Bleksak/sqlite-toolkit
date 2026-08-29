<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TargetTableIndexed extends AbstractTargetTable
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== Token::KIND_BY) {
            throw ParseError::unexpected($token);
        }

        return new TargetTableIndexedBy($this->host, $this->target);
    }
}
