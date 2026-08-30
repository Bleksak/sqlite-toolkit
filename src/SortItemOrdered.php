<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class SortItemOrdered extends AbstractSortItem
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_NULLS) {
            return new SortItemNulls(
                $this->host,
                $this->items,
                $this->numbering,
                $this->item,
            );
        }

        return $this->endOfList($kind, $text, $start, $end);
    }
}
