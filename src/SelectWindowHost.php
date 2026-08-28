<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\WindowDefn;
use Bleksak\SqliteParser\Ast\WindowSpec;

/**
 * Receives one definition of a select's WINDOW clause.
 *
 * @internal
 */
final readonly class SelectWindowHost implements WindowSpecHostInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
        /** The window name. */
        public Name $name,
    ) {}

    #[\Override]
    public function completeWindowSpec(WindowSpec $spec): StateInterface
    {
        $this->context->window[] = new WindowDefn(
            name: $this->name,
            spec: $spec,
            start: $this->name->start,
            end: $spec->end,
        );

        return new SelectWindowComplete($this->context, $spec->end);
    }
}
