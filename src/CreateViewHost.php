<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\Select;

final readonly class CreateViewHost implements SelectHostInterface
{
    /** @param list<Name> $columns */
    public function __construct(
        public CreateContext $context,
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
