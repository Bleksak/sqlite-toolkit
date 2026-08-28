<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT and integer-literal select-list items have been
 * consumed; a comma, the trailing semicolon, or the end of input is
 * expected.
 */
final class SelectItemInteger extends AbstractSelectIntegerItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Comma => new SelectItemIntegerComma(
                $this->start,
                $token->end,
            ),
            TokenKind::Semicolon => new SelectItemIntegerSemicolon(
                $this->start,
                $this->end,
            ),
            default => throw StateMachine::unexpected($token),
        };
    }
}
