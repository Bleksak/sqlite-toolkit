<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

/** @internal */
class ExpressionFrame
{
    public function __construct(
        /** @var list<AbstractExpr> The enclosing operand stack. */
        public array $operands,
        /** @var list<PendingOperatorInterface> The enclosing operator stack. */
        public array $operators,
        public int $start,
        /** @var list<AbstractExpr> Items completed inside this frame. */
        public array $items = [],
    ) {}
}
