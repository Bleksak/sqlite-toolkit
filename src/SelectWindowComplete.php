<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A window definition has been consumed; the comma before the
 * next one, a later clause, the trailing semicolon, or the end of
 * input is expected.
 */
final class SelectWindowComplete extends AbstractCompleteSelect
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Comma) {
            return new SelectWindow($this->context, $token->end);
        }

        if ($token->kind === TokenKind::Semicolon) {
            return new SelectSemicolon($this->context, $this->end);
        }

        return (
            SelectClause::next(
                $this->context,
                $token,
                [
                    TokenKind::Window,
                    TokenKind::Order,
                    TokenKind::Limit,
                ],
            ) ?? $this->compound($token) ?? $this->endOfSelect(
                $token,
                $temporaryAst,
            )
        );
    }
}
