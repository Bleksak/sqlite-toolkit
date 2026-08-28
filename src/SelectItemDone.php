<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A select-list item is settled, alias and all. The comma before
 * the next item, the next clause, the trailing semicolon, or the end
 * of input is expected.
 */
final class SelectItemDone extends AbstractCompleteSelect
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Comma => SelectItemHost::begin(
                $this->context,
                $token->end,
            ),
            TokenKind::From => SelectFromHost::begin(
                $this->context,
                $token->end,
            ),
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
