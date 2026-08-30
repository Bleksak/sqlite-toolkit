<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Select;

final readonly class ExpressionInSelectHost implements SelectHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public AbstractExpr $left,
        public bool $not,
    ) {}

    #[\Override]
    public function completeSelect(Select $select): StateInterface
    {
        return new ExpressionInSelect(
            $this->stack,
            $this->left,
            $this->not,
            $select,
        );
    }
}
