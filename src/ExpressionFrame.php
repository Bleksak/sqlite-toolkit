<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * One open parenthesis of an expression: the operand and operator
 * stacks of the enclosing expression, put aside until the closing
 * parenthesis, plus the comma-separated items completed inside it.
 *
 * A plain frame is grouping — one item — or a row value. What a
 * parenthesis holds otherwise is a subclass, so what that kind of
 * frame needs is always there.
 *
 * @internal
 */
class ExpressionFrame
{
    public function __construct(
        /** @var list<AbstractExpr> The enclosing operand stack. */
        public array $operands,
        /** @var list<PendingOperatorInterface> The enclosing operator stack. */
        public array $operators,
        /** Offset of the opening parenthesis. */
        public int $start,
        /** @var list<AbstractExpr> Items completed inside this frame. */
        public array $items = [],
    ) {}
}
