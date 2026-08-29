<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\Star;

final readonly class SelectItemHost implements StarHostInterface
{
    public function __construct(
        public SelectContext $context,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->context->items[] = SelectItemComplete::item($expr);

        return new SelectItemComplete($this->context, $expr);
    }

    #[\Override]
    public function star(int $start, int $end): StateInterface
    {
        $this->context->items[] = new SelectItem(
            expr: new Star(start: $start, end: $end),
            starTable: null,
            alias: null,
            start: $start,
            end: $end,
        );

        return new SelectItemDone($this->context, $end);
    }

    #[\Override]
    public function qualifiedStar(Name $table, int $end): StateInterface
    {
        $this->context->items[] = new SelectItem(
            expr: null,
            starTable: $table,
            alias: null,
            start: $table->start,
            end: $end,
        );

        return new SelectItemDone($this->context, $end);
    }

    public static function begin(
        SelectContext $context,
        int $end,
    ): ExpressionState {
        return ExpressionState::operand(
            new ExpressionStack(new self($context), $context->numbering),
            $end,
        );
    }
}
