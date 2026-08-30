<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Enum\SortOrder;
use Bleksak\SqliteToolkit\Lexer\Token;

final class SortItemComplete extends AbstractSortItem
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match ($kind) {
            Token::KIND_ASC => new SortItemOrdered(
                $this->host,
                $this->items,
                $this->numbering,
                $this->ordered(SortOrder::Asc, $kind, $text, $start, $end),
            ),
            Token::KIND_DESC => new SortItemOrdered(
                $this->host,
                $this->items,
                $this->numbering,
                $this->ordered(SortOrder::Desc, $kind, $text, $start, $end),
            ),
            Token::KIND_NULLS => new SortItemNulls(
                $this->host,
                $this->items,
                $this->numbering,
                $this->item,
            ),
            default => $this->endOfList($kind, $text, $start, $end),
        };
    }
}
