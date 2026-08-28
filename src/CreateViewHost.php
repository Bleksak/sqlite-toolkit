<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Select;

/**
 * Receives the select of a CREATE VIEW.
 *
 * @internal
 */
final readonly class CreateViewHost implements SelectHostInterface
{
    /** @param list<Name> $columns */
    public function __construct(
        /** The head of the CREATE read so far. */
        public CreateContext $context,
        /** The view column names. */
        public array $columns,
    ) {}

    #[\Override]
    public function completeSelect(Select $select): StateInterface
    {
        return new CreateViewComplete(
            $this->context,
            $select->end,
            $this->columns,
            $select,
        );
    }
}
