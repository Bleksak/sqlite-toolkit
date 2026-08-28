<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A state in which one RETURNING item is complete.
 *
 * @internal
 */
abstract class AbstractReturningItem implements StateInterface
{
    /** @param list<SelectItem> $items */
    public function __construct(
        /** Where the finished list goes. */
        public ReturningHostInterface $host,
        /** The items completed before this one. */
        public array $items,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** The item being read. */
        public SelectItem $item,
    ) {}

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->finished()->build($temporaryAst);
    }

    /** The item with an alias put on it. */
    final protected function aliased(Name $alias): SelectItem
    {
        return new SelectItem(
            expr: $this->item->expr,
            starTable: $this->item->starTable,
            alias: $alias,
            start: $this->item->start,
            end: $alias->end,
        );
    }

    /**
     * The state after $token, which is neither an alias nor the comma
     * before the next item, so it ends the list.
     */
    final protected function endOfList(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Comma) {
            return ReturningItemHost::begin(
                $this->host,
                [...$this->items, $this->item],
                $this->numbering,
                $token->end,
            );
        }

        return $this->finished()->next($token, $temporaryAst);
    }

    private function finished(): StateInterface
    {
        return $this->host->completeReturning([...$this->items, $this->item]);
    }
}
