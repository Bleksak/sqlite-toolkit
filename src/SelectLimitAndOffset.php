<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class SelectLimitAndOffset extends AbstractCompleteSelect
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== Token::KIND_SEMICOLON) {
            return $this->compound($token) ?? $this->endOfSelect($token);
        }

        return new SelectSemicolon($this->context, $this->end);
    }
}
