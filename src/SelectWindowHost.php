<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\WindowDefn;
use Bleksak\SqliteToolkit\Ast\WindowSpec;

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
