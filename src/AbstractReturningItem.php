<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\SelectItem;
use Bleksak\SqliteToolkit\Lexer\Token;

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

    final protected function endOfList(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_COMMA) {
            return ReturningItemHost::begin(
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
        return $this->host->completeReturning([...$this->items, $this->item]);
    }
}
