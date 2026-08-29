<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\SortOrder;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class SortItemComplete extends AbstractSortItem
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            Token::KIND_ASC => new SortItemOrdered(
                $this->host,
                $this->items,
                $this->numbering,
                $this->ordered(SortOrder::Asc, $token),
            ),
            Token::KIND_DESC => new SortItemOrdered(
                $this->host,
                $this->items,
                $this->numbering,
                $this->ordered(SortOrder::Desc, $token),
            ),
            Token::KIND_NULLS => new SortItemNulls(
                $this->host,
                $this->items,
                $this->numbering,
                $this->item,
            ),
            default => $this->endOfList($token),
        };
    }
}
