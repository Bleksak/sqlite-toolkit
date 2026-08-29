<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Select;

/** @internal */
final readonly class CteBodyHost implements SelectHostInterface
{
    public function __construct(
        public CteContext $context,
        public int $parenStart,
        public CteDefinitionContext $definition,
    ) {}

    #[\Override]
    public function completeSelect(Select $select): StateInterface
    {
        return new CteBodyClose(
            $this->context,
            $select->end,
            $this->parenStart,
            $this->definition,
            $select,
        );
    }
}
