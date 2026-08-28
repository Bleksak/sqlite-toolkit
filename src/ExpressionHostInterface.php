<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Where a finished expression goes. The expression states read tokens
 * until one arrives that cannot continue the expression; they then
 * fold what they have and hand it to the host, which returns the state
 * that owns the rest of the statement. That state consumes the
 * terminating token.
 *
 * @internal
 */
interface ExpressionHostInterface
{
    /** The state the machine is in once $expr is complete. */
    public function complete(AbstractExpr $expr): StateInterface;
}
