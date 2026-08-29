<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/** @internal */
final readonly class FromOnHost implements ExpressionHostInterface
{
    /** @param list<FromTermContext> $terms */
    public function __construct(
        public FromListHostInterface $host,
        public array $terms,
        public FromTermContext $pending,
        public JoinContext $join,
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
