<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/** @internal */
final readonly class ExpressionCastHost implements ExpressionHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public int $start,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new ExpressionCastValue($this->stack, $this->start, $expr);
    }
}
