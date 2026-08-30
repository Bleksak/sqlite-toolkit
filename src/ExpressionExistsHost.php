<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Select;

final readonly class ExpressionExistsHost implements SelectHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public int $start,
    ) {}

    #[\Override]
    public function completeSelect(Select $select): StateInterface
    {
        return new ExpressionExistsClose($this->stack, $this->start, $select);
    }
}
