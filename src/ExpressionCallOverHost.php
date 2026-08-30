<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Call;
use Bleksak\SqliteToolkit\Ast\WindowRef;
use Bleksak\SqliteToolkit\Ast\WindowSpec;

final readonly class ExpressionCallOverHost implements WindowSpecHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public Call $call,
    ) {}

    #[\Override]
    public function completeWindowSpec(WindowSpec $spec): StateInterface
    {
        return new ExpressionCallClosed($this->stack, $this->call)->withWindow(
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
