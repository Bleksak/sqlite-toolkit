<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A select-list item is settled, alias and all. The comma before
 * the next item, the FROM clause, a later clause, the trailing
 * semicolon, or the end of input is expected.
 */
final class SelectItemDone extends AbstractCompleteSelect
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Comma) {
            return SelectItemHost::begin($this->context, $token->end);
        }

        if ($token->kind === TokenKind::From) {
            return SelectFromHost::begin($this->context, $token->end);
        }

        if ($token->kind === TokenKind::Semicolon) {
            return new SelectSemicolon($this->context, $this->end);
        }

        return SelectClause::next($this->context, $token, [
            TokenKind::Where,
            TokenKind::Group,
            TokenKind::Window,
            TokenKind::Order,
            TokenKind::Limit,
        ]) ?? $this->compound($token) ?? $this->endOfSelect($token, $temporaryAst);
    }
}
