<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\WindowRef;
use Bleksak\SqliteParser\Ast\WindowSpec;

/**
 * Receives the window specification of a call's OVER clause.
 *
 * @internal
 */
final readonly class ExpressionCallOverHost implements WindowSpecHostInterface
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
    public function completeWindowSpec(WindowSpec $spec): StateInterface
    {
        return new ExpressionCallClosed(
            $this->stack,
            $this->host,
            $this->call,
        )->withWindow(
            new WindowRef(
                spec: $spec,
                name: null,
                start: $spec->start,
                end: $spec->end,
            ),
            $spec->end,
        );
    }
}
