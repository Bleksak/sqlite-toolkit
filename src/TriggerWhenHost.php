<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the WHEN condition of a trigger.
 *
 * @internal
 */
final readonly class TriggerWhenHost implements ExpressionHostInterface
{
    public function __construct(
        /** The trigger read so far. */
        public TriggerContext $trigger,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->trigger->when = $expr;

        return new TriggerWhenComplete($this->trigger, $expr->end);
    }
}
