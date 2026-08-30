<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

final readonly class AttachFileHost implements ExpressionHostInterface
{
    public function __construct(
        public int $start,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new AttachFile($this->start, $expr->end, $expr);
    }

    public static function begin(int $start, int $end): ExpressionState
    {
        return ExpressionState::operand(
            new ExpressionStack(new self($start)),
            $end,
        );
    }
}
