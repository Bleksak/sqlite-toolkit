<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * One open parenthesis of an expression: the operand and operator
 * stacks of the enclosing expression, put aside until the closing
 * parenthesis, plus the comma-separated items completed inside it.
 *
 * @internal
 */
final class ExpressionFrame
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
        /** What this parenthesis turned out to be. */
        public ExpressionFrameKind $kind = ExpressionFrameKind::Group,
        /** The left operand of the IN whose list this frame is. */
        public ?AbstractExpr $inLeft = null,
        /** Whether that IN was negated. */
        public bool $inNot = false,
        /** The call whose argument list this frame is. */
        public ?CallContext $call = null,
    ) {}
}
