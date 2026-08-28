<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the ON condition of a join.
 *
 * @internal
 */
final readonly class FromOnHost implements ExpressionHostInterface
{
    /** @param list<FromTermContext> $terms */
    public function __construct(
        /** Where the finished list goes. */
        public FromListHostInterface $host,
        /** The terms completed so far. */
        public array $terms,
        /** The term being read. */
        public FromTermContext $pending,
        /** The join the condition belongs to. */
        public JoinContext $join,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new FromJoined(
            $this->host,
            $this->terms,
            $this->pending->withJoin($this->join->withOn($expr), $expr->end),
            $this->numbering,
        );
    }
}
