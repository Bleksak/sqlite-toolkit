<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the expression being cast.
 *
 * @internal
 */
final readonly class ExpressionCastHost implements ExpressionHostInterface
{
    public function __construct(
        /** The stacks of the expression the CAST is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset of the CAST keyword. */
        public int $start,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new ExpressionCastValue(
            $this->stack,
            $this->host,
            $this->start,
            $expr,
        );
    }
}
