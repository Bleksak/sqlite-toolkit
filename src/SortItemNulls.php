<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\SortNulls;
use Bleksak\SqliteToolkit\Lexer\Token;

final class SortItemNulls extends AbstractSortItem
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match ($kind) {
            Token::KIND_FIRST => new SortItemDone(
                $this->host,
                $this->items,
                $this->numbering,
                $this->withNulls(SortNulls::First, $kind, $text, $start, $end),
            ),
            Token::KIND_LAST => new SortItemDone(
                $this->host,
                $this->items,
                $this->numbering,
                $this->withNulls(SortNulls::Last, $kind, $text, $start, $end),
            ),
            default => throw ParseError::unexpected($text, $start),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->item->end);
    }
}
