<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;

/** @internal */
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
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack(),
            new self($start, $filename, $alias),
            $end,
        );
    }
}
