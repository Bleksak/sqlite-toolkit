<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\SelectItem;
use Bleksak\SqliteToolkit\Ast\Star;

final readonly class ReturningItemHost implements StarHostInterface
{
    /** @param list<SelectItem> $items */
    public function __construct(
        public ReturningHostInterface $host,
        public array $items,
        public ParameterNumbering $numbering,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new ReturningItemComplete(
            $this->host,
            $this->items,
            $this->numbering,
            new SelectItem(
                expr: $expr,
                starTable: null,
                alias: null,
                start: $expr->start,
                end: $expr->end,
            ),
        );
    }

    #[\Override]
    public function star(int $start, int $end): StateInterface
    {
        return new ReturningItemDone(
            $this->host,
            $this->items,
            $this->numbering,
            new SelectItem(
                expr: new Star(start: $start, end: $end),
                starTable: null,
                alias: null,
                start: $start,
                end: $end,
            ),
        );
    }

    #[\Override]
    public function qualifiedStar(Name $table, int $end): StateInterface
    {
        return new ReturningItemDone(
            $this->host,
            $this->items,
            $this->numbering,
            new SelectItem(
                expr: null,
                starTable: $table,
                alias: null,
                start: $table->start,
                end: $end,
            ),
        );
    }

    /** @param list<SelectItem> $items */
    public static function begin(
        ReturningHostInterface $host,
        array $items,
        ParameterNumbering $numbering,
        int $end,
    ): ExpressionState {
        return ExpressionState::operand(
            new ExpressionStack(
                new self($host, $items, $numbering),
                $numbering,
            ),
            $end,
        );
    }
}
