<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;

final class ConflictPolicy extends AbstractAstNode
{
    public function __construct(
        public readonly ConflictPolicyKind $kind,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
