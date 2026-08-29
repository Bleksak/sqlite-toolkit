<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class SelectWindowComplete extends AbstractCompleteSelect
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_COMMA) {
            return new SelectWindow($this->context, $token->end);
        }

        if ($token->kind === Token::KIND_SEMICOLON) {
            return new SelectSemicolon($this->context, $this->end);
        }

        return (
            SelectClause::next(
                $this->context,
                $token,
                [
                    Token::KIND_WINDOW,
                    Token::KIND_ORDER,
                    Token::KIND_LIMIT,
                ],
            ) ?? $this->compound($token) ?? $this->endOfSelect($token)
        );
    }
}
