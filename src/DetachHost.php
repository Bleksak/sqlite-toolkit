<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/** @internal */
final readonly class DetachHost implements ExpressionHostInterface
{
    public function __construct(
        public int $start,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new DetachNamed($this->start, $expr->end, $expr);
    }

    public static function begin(int $start, int $end): ExpressionOperand
    {
        return new ExpressionOperand(
            new ExpressionStack(),
            new self($start),
            $end,
        );
    }
}
