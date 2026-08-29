<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Select;

/** @internal */
final readonly class ExpressionExistsHost implements SelectHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public int $start,
    ) {}

    #[\Override]
    public function completeSelect(Select $select): StateInterface
    {
        return new ExpressionExistsClose(
            $this->stack,
            $this->host,
            $this->start,
            $select,
        );
    }
}
