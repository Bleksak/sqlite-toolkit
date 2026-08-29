<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/** @internal */
final readonly class ColumnDefaultHost implements ExpressionHostInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
        public ColumnDefContext $column,
        public int $constraintStart,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new ColumnDefaultClose(
            $this->host,
            $this->column,
            $expr->end,
            $this->constraintStart,
            $expr,
        );
    }
}
