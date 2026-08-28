<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\SortNulls;
use Bleksak\SqliteParser\Ast\Enum\SortOrder;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A state in which one sort item is complete. What may still follow
 * differs — ASC/DESC only right after the expression, NULLS after
 * that — but the comma that starts the next item and the end of the
 * list are the same everywhere.
 *
 * @internal
 */
abstract class AbstractSortItem implements StateInterface
{
    /** @param list<SortItem> $items */
    public function __construct(
        /** Where the finished list goes. */
        public SortListHostInterface $host,
        /** The sort items completed before this one. */
        public array $items,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** The item being read. */
        public SortItem $item,
    ) {}

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->finished()->build($temporaryAst);
    }

    /** The item with an ASC/DESC direction. */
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

    /** The item with a NULLS FIRST/LAST placement. */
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

    /**
     * The state after $token, which is neither a suffix of this item
     * nor the comma before the next one, so it ends the list.
     */
    final protected function endOfList(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Comma) {
            return SortItemHost::begin(
                $this->host,
                [...$this->items, $this->item],
                $this->numbering,
                $token->end,
            );
        }

        return $this->finished()->next($token, $temporaryAst);
    }

    /** The state that owns the statement once the list is complete. */
    private function finished(): StateInterface
    {
        return $this->host->completeSortList([...$this->items, $this->item]);
    }
}
