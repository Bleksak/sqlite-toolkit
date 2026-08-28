<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the parenthesized expression of a DEFAULT constraint.
 *
 * @internal
 */
final readonly class ColumnDefaultHost implements ExpressionHostInterface
{
    public function __construct(
        /** Where the finished column goes. */
        public ColumnDefHostInterface $host,
        /** The column being read. */
        public ColumnDefContext $column,
        /** Offset where the constraint starts. */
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
