<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Call;

/**
 * Receives the WHERE expression of a call's FILTER clause.
 *
 * @internal
 */
final readonly class ExpressionCallFilterHost implements ExpressionHostInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** The call read so far. */
        public Call $call,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new ExpressionCallFilterClose(
            $this->stack,
            $this->host,
            $this->call,
            $expr,
        );
    }
}
