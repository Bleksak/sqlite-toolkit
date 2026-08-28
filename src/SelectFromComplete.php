<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The FROM clause has been consumed; the next clause, the
 * trailing semicolon, or the end of input is expected.
 */
final class SelectFromComplete extends AbstractCompleteSelect
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Where => SelectWhereHost::begin(
                $this->context,
                $token->end,
            ),
            TokenKind::Limit => new SelectLimit($this->context, $token->end),
            TokenKind::Semicolon => new SelectSemicolon(
                $this->context,
                $this->end,
            ),
            default => $this->endOfSelect($token, $temporaryAst),
        };
    }
}
