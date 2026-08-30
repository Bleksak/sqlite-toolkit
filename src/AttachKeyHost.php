<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Name;

final readonly class AttachKeyHost implements ExpressionHostInterface
{
    public function __construct(
        public int $start,
        public AbstractExpr $filename,
        public Name $alias,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new AttachKey(
            $this->start,
            $expr->end,
            $this->filename,
            $this->alias,
            $expr,
        );
    }

    public static function begin(
        int $start,
        AbstractExpr $filename,
        Name $alias,
        int $end,
    ): ExpressionState {
        return ExpressionState::operand(
            new ExpressionStack(new self($start, $filename, $alias)),
            $end,
        );
    }
}
