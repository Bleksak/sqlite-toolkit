<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Select;

final readonly class ExpressionSubqueryHost implements SelectHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
    ) {}

    #[\Override]
    public function completeSelect(Select $select): StateInterface
    {
        return new ExpressionSubquery($this->stack, $select);
    }
}
