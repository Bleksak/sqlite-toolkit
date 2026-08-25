<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\FrameExclude;
use Bleksak\SqliteParser\Ast\Enum\FrameKind;

// Does not extend AbstractAstNode: the frame bound properties $start/$end clash
// with AbstractAstNode's int source-span properties (see CaseExpr for the same
// PHP limitation). Carries its own offsets instead.
final class Frame
{
    public function __construct(
        public readonly ?FrameKind $kind,
        public readonly FrameBound $start,
        public readonly ?FrameBound $end,
        public readonly ?FrameExclude $exclude,
        public readonly int $startOffset,
        public readonly int $endOffset,
    ) {}
}
