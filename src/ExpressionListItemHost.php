<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives one item of a comma-separated expression list.
 *
 * @internal
 */
final readonly class ExpressionListItemHost implements ExpressionHostInterface
{
    /** @param list<AbstractExpr> $items */
    public function __construct(
        /** Where the finished list goes. */
        public ExpressionListHostInterface $host,
        /** The items completed so far. */
        public array $items,
        /** Numbers the bound parameters of the statement. */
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

    /**
     * Begins the next item of the list.
     *
     * @param list<AbstractExpr> $items
     */
    public static function begin(
        ExpressionListHostInterface $host,
        array $items,
        ParameterNumbering $numbering,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack($numbering),
            new self($host, $items, $numbering),
            $end,
        );
    }
}
