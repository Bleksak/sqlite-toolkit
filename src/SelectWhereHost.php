<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\Distinct;

/**
 * Receives the WHERE expression of a select and hands the statement
 * back to the select machine.
 *
 * @internal
 */
final readonly class SelectWhereHost implements ExpressionHostInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** The ALL/DISTINCT modifier of the select. */
        public Distinct $distinct,
        /** @var list<FromTermContext> The completed from-terms. */
        public array $fromTerms,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new SelectWhereComplete(
            $this->start,
            $expr->end,
            $this->distinct,
            $this->fromTerms,
            $expr,
        );
    }
}
