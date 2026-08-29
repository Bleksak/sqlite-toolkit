<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Select;

/** @internal */
final readonly class ExpressionInSelectHost implements SelectHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public AbstractExpr $left,
        public bool $not,
    ) {}

    #[\Override]
    public function completeSelect(Select $select): StateInterface
    {
        return new ExpressionInSelect(
            $this->stack,
            $this->host,
            $this->left,
            $this->not,
            $select,
        );
    }
}
