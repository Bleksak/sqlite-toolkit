<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class SortItemOrdered extends AbstractSortItem
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Nulls) {
            return new SortItemNulls(
                $this->host,
                $this->items,
                $this->numbering,
                $this->item,
            );
        }

        return $this->endOfList($token);
    }
}
