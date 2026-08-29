<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Call;

/** @internal */
final readonly class ExpressionCallFilterHost implements ExpressionHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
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
