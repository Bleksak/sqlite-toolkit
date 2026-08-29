<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\WindowDefn;
use Bleksak\SqliteParser\Ast\WindowSpec;

/** @internal */
final readonly class SelectWindowHost implements WindowSpecHostInterface
{
    public function __construct(
        public SelectContext $context,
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
