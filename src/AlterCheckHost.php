<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Name;

final readonly class AlterCheckHost implements ExpressionHostInterface
{
    public function __construct(
        public AlterContext $context,
        public int $actionStart,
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
