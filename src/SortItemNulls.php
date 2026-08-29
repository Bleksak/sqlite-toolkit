<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\SortNulls;
use Bleksak\SqliteParser\Lexer\Token;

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
