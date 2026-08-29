<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/** @internal */
final readonly class TriggerWhenHost implements ExpressionHostInterface
{
    public function __construct(
        public TriggerContext $trigger,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->trigger->when = $expr;

        return new TriggerWhenComplete($this->trigger, $expr->end);
    }
}
