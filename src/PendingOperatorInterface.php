<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Precedence;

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
    public function precedence(): Precedence;

    /** Whether an operator of equal precedence binds to the right. */
    public function rightAssociative(): bool;

    /**
     * Folds this operator into the operands waiting on $stack: takes
     * as many as it needs and pushes back what they build. Each
     * operator knows its own arity, so the stack does not have to ask.
     */
    public function fold(ExpressionStack $stack): void;
}
