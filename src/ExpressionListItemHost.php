<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

final readonly class ExpressionListItemHost implements ExpressionHostInterface
{
    /** @param list<AbstractExpr> $items */
    public function __construct(
        public ExpressionListHostInterface $host,
        public array $items,
        public ParameterNumbering $numbering,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new ExpressionListItem(
            $this->host,
            [...$this->items, $expr],
            $this->numbering,
        );
    }

    /** @param list<AbstractExpr> $items */
    public static function begin(
        ExpressionListHostInterface $host,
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
