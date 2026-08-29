<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
abstract class AbstractReturningItem implements StateInterface
{
    /** @param list<SelectItem> $items */
    public function __construct(
        public ReturningHostInterface $host,
        public array $items,
        public ParameterNumbering $numbering,
        public SelectItem $item,
    ) {}

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->finished()->build();
    }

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

    final protected function endOfList(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Comma) {
            return ReturningItemHost::begin(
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
        return $this->host->completeReturning([...$this->items, $this->item]);
    }
}
