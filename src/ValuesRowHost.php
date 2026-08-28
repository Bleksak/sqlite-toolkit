<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the expressions of one VALUES row.
 *
 * @internal
 */
final readonly class ValuesRowHost implements ExpressionListHostInterface
{
    /** @param list<list<AbstractExpr>> $rows */
    public function __construct(
        /** Where the finished rows go. */
        public ValuesRowsHostInterface $host,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** Offset of the VALUES keyword. */
        public int $start,
        /** The rows read before this one. */
        public array $rows,
    ) {}

    #[\Override]
    public function completeExpressionList(array $items): StateInterface
    {
        return new ValuesRowClose($this->host, $this->numbering, $this->start, [
            ...$this->rows,
            $items,
        ]);
    }
}
