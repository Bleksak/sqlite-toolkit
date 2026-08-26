<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;

final readonly class ConflictPolicy extends AbstractAstNode
{
    public function __construct(
        public ConflictPolicyKind $kind,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \strtoupper($this->kind->value);
    }
}
