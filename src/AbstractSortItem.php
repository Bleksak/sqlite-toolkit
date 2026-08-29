<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\SortNulls;
use Bleksak\SqliteParser\Ast\Enum\SortOrder;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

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

    final protected function ordered(SortOrder $order, Token $token): SortItem
    {
        return new SortItem(
            expr: $this->item->expr,
            order: $order,
            nulls: $this->item->nulls,
            start: $this->item->start,
            end: $token->end,
        );
    }

    final protected function withNulls(SortNulls $nulls, Token $token): SortItem
    {
        return new SortItem(
            expr: $this->item->expr,
            order: $this->item->order,
            nulls: $nulls,
            start: $this->item->start,
            end: $token->end,
        );
    }

    final protected function endOfList(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Comma) {
            return SortItemHost::begin(
                $this->host,
                [...$this->items, $this->item],
                $this->numbering,
                $token->end,
            );
        }

        return $this->finished()->next($token);
    }

    private function finished(): StateInterface
    {
        return $this->host->completeSortList([...$this->items, $this->item]);
    }
}
