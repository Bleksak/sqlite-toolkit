<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

final readonly class TableCheckHost implements ExpressionHostInterface
{
    public function __construct(
        public CreateTableContext $body,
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
