<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * An operator that has been consumed but whose operands are not all
 * on the stack yet. ExpressionStack folds it once a token of looser
 * or equal binding arrives.
 *
 * @internal
 */
interface PendingOperatorInterface
{
    /** The binding level, one of the Precedence constants. */
    public function precedence(): int;

    /** Whether an operator of equal precedence binds to the right. */
    public function rightAssociative(): bool;
}
