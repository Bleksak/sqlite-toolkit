<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class SelectOrderComplete extends AbstractCompleteSelect
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_SEMICOLON) {
            return new SelectSemicolon($this->context, $this->end);
        }

        return (
            SelectClause::next(
                $this->context,
                $token,
                [
                    Token::KIND_LIMIT,
                ],
            ) ?? $this->compound($token) ?? $this->endOfSelect($token)
        );
    }
}
