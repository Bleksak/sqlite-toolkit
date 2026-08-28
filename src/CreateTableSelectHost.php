<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Select;

/**
 * Receives the select of a CREATE TABLE … AS.
 *
 * @internal
 */
final readonly class CreateTableSelectHost implements SelectHostInterface
{
    public function __construct(
        /** The head of the CREATE read so far. */
        public CreateContext $context,
    ) {}

    #[\Override]
    public function completeSelect(Select $select): StateInterface
    {
        return new CreateTableAsSelect($this->context, $select->end, $select);
    }
}
