<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the schema expression of a DETACH.
 *
 * @internal
 */
final readonly class DetachHost implements ExpressionHostInterface
{
    public function __construct(
        /** Offset of the DETACH keyword. */
        public int $start,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new DetachNamed($this->start, $expr->end, $expr);
    }

    /** Begins the schema expression. */
    public static function begin(int $start, int $end): ExpressionOperand
    {
        return new ExpressionOperand(
            new ExpressionStack(),
            new self($start),
            $end,
        );
    }
}
