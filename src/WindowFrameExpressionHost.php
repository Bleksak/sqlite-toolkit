<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

final readonly class WindowFrameExpressionHost implements
    ExpressionHostInterface
{
    public function __construct(
        public WindowSpecHostInterface $host,
        public WindowSpecContext $spec,
        public bool $between,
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
