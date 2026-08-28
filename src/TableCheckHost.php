<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the expression of a table CHECK constraint.
 *
 * @internal
 */
final readonly class TableCheckHost implements ExpressionHostInterface
{
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** Offset where the constraint starts. */
        public int $constraintStart,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new TableCheckClose(
            $this->body,
            $expr->end,
            $this->constraintStart,
            $expr,
        );
    }
}
