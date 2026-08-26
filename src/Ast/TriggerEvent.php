<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\TriggerEventKind;
use Bleksak\SqliteParser\SqlFormatter;

final readonly class TriggerEvent extends AbstractAstNode
{
    /** @param list<Name> $columns */
    public function __construct(
        public TriggerEventKind $kind,
        public array $columns,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return (
            \strtoupper($this->kind->value)
            . (
                $this->columns === []
                    ? ''
                    : ' OF ' . $f->inlineList($this->columns)
            )
        );
    }
}
