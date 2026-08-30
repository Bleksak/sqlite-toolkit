<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class SelectItemDone extends AbstractCompleteSelect
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_COMMA) {
            return SelectItemHost::begin($this->context, $end);
        }

        if ($kind === Token::KIND_FROM) {
            return SelectFromHost::begin($this->context, $end);
        }

        if ($kind === Token::KIND_SEMICOLON) {
            return new SelectSemicolon($this->context, $this->end);
        }

        return SelectClause::next($this->context, $kind, $text, $start, $end, [
            Token::KIND_WHERE,
            Token::KIND_GROUP,
            Token::KIND_WINDOW,
            Token::KIND_ORDER,
            Token::KIND_LIMIT,
        ]) ?? $this->compound($kind, $text, $start, $end) ?? $this->endOfSelect($kind, $text, $start, $end);
    }
}
