<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Call;

/**
 * A host that wants the call itself rather than an expression built
 * around it. A table-valued function in FROM or on the right of an IN
 * has a call's shape but is not an expression: it ends at its closing
 * parenthesis, and what follows belongs to the enclosing clause.
 *
 * @internal
 */
interface CallHostInterface extends ExpressionHostInterface
{
    /** The state the machine is in once the call is complete. */
    public function completeCall(Call $call): StateInterface;
}
