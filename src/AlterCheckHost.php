<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;

/**
 * Receives the expression of an added CHECK constraint.
 *
 * @internal
 */
final readonly class AlterCheckHost implements ExpressionHostInterface
{
    public function __construct(
        /** The ALTER TABLE read so far. */
        public AlterContext $context,
        /** Offset where the action starts. */
        public int $actionStart,
        /** The constraint name, if CONSTRAINT gave one. */
        public ?Name $name,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new AlterCheckClose(
            $this->context,
            $expr->end,
            $this->actionStart,
            $this->name,
            $expr,
        );
    }
}
