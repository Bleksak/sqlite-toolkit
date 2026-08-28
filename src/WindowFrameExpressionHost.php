<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the expression of a frame bound.
 *
 * @internal
 */
final readonly class WindowFrameExpressionHost implements
    ExpressionHostInterface
{
    public function __construct(
        /** Where the finished spec goes. */
        public WindowSpecHostInterface $host,
        /** The spec read so far. */
        public WindowSpecContext $spec,
        /** Whether the frame is a BETWEEN of two bounds. */
        public bool $between,
        /** Whether this is the second bound of a BETWEEN. */
        public bool $second,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new WindowFrameExpressionBound(
            $this->host,
            $this->spec,
            $this->between,
            $this->second,
            $expr,
        );
    }
}
