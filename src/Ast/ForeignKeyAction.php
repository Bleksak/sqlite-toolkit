<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ForeignKeyActionKind;
use Bleksak\SqliteParser\SqlFormatter;

final readonly class ForeignKeyAction extends AbstractAstNode
{
    public function __construct(
        public ForeignKeyActionKind $kind,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return \strtoupper($this->kind->value);
    }
}
