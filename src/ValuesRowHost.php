<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/** @internal */
final readonly class ValuesRowHost implements ExpressionListHostInterface
{
    /** @param list<list<AbstractExpr>> $rows */
    public function __construct(
        public ValuesRowsHostInterface $host,
        public ParameterNumbering $numbering,
        public int $start,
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
