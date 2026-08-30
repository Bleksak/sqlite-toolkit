<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

final readonly class ColumnGeneratedHost implements ExpressionHostInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
        public ColumnDefContext $column,
        public int $constraintStart,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new ColumnGeneratedClose(
            $this->host,
            $this->column,
            $expr->end,
            $this->constraintStart,
            $expr,
        );
    }
}
