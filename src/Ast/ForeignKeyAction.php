<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ForeignKeyActionKind;

final class ForeignKeyAction extends AbstractAstNode
{
    public function __construct(
        public readonly ForeignKeyActionKind $kind,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
