<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The ORDER BY sort list has been consumed; LIMIT, the trailing
 * semicolon, or the end of input is expected.
 */
final class SelectOrderComplete extends AbstractCompleteSelect
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Semicolon) {
            return new SelectSemicolon($this->context, $this->end);
        }

        return (
            SelectClause::next(
                $this->context,
                $token,
                [
                    TokenKind::Limit,
                ],
            ) ?? $this->compound($token) ?? $this->endOfSelect(
                $token,
                $temporaryAst,
            )
        );
    }
}
