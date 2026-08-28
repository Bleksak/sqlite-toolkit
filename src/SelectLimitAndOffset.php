<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A complete LIMIT clause with an offset has been consumed; the
 * trailing semicolon or the end of input is expected.
 */
final class SelectLimitAndOffset extends AbstractCompleteSelect
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Semicolon) {
            return (
                $this->compound($token) ?? $this->endOfSelect(
                    $token,
                    $temporaryAst,
                )
            );
        }

        return new SelectSemicolon($this->context, $this->end);
    }
}
