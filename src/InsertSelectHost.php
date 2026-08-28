<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectSource;

/**
 * Receives the select that is the source of an INSERT.
 *
 * @internal
 */
final readonly class InsertSelectHost implements SelectHostInterface
{
    public function __construct(
        /** The clauses of the INSERT read so far. */
        public InsertContext $context,
    ) {}

    #[\Override]
    public function completeSelect(Select $select): StateInterface
    {
        $this->context->source = new SelectSource(
            select: $select,
            start: $select->start,
            end: $select->end,
        );

        return new InsertSourceComplete($this->context, $select->end);
    }
}
