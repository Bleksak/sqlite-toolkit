<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\SortNulls;
use Bleksak\SqliteToolkit\Ast\Enum\SortOrder;
use Bleksak\SqliteToolkit\Ast\SortItem;
use Bleksak\SqliteToolkit\Lexer\Token;

/** @internal */
abstract class AbstractSortItem implements StateInterface
{
    /** @param list<SortItem> $items */
    public function __construct(
        public SortListHostInterface $host,
        public array $items,
        public ParameterNumbering $numbering,
        public SortItem $item,
    ) {}

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->finished()->build();
    }

    final protected function ordered(
        SortOrder $order,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): SortItem {
        return new SortItem(
            expr: $this->item->expr,
            order: $order,
            nulls: $this->item->nulls,
            start: $this->item->start,
            end: $end,
        );
    }

    final protected function withNulls(
        SortNulls $nulls,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): SortItem {
        return new SortItem(
            expr: $this->item->expr,
            order: $this->item->order,
            nulls: $nulls,
            start: $this->item->start,
            end: $end,
        );
    }

    final protected function endOfList(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_COMMA) {
            return SortItemHost::begin(
                $this->host,
                [...$this->items, $this->item],
                $this->numbering,
                $end,
            );
        }

        return $this->finished()->next($kind, $text, $start, $end);
    }

    private function finished(): StateInterface
    {
        return $this->host->completeSortList([...$this->items, $this->item]);
    }
}
