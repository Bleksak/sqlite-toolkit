<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Select;

/**
 * Receives the select of one common table expression.
 *
 * @internal
 */
final readonly class CteBodyHost implements SelectHostInterface
{
    public function __construct(
        /** The WITH clause read so far. */
        public CteContext $context,
        /** Offset of the opening parenthesis. */
        public int $parenStart,
        /** The definition being read. */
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
