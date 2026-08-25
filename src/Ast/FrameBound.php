<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\FrameBoundKind;

final class FrameBound extends AbstractAstNode
{
    public function __construct(
        public readonly FrameBoundKind $kind,
        public readonly ?Expr $expr,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
