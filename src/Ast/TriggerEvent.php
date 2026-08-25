<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\TriggerEventKind;

final readonly class TriggerEvent extends AbstractAstNode
{
    /** @param list<Name>|null $columns */
    public function __construct(
        public TriggerEventKind $kind,
        public ?array $columns,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
