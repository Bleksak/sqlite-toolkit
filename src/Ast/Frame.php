<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

// Does not extend AstNode: the frame bound properties $start/$end clash
// with AstNode's int source-span properties (see CaseExpr for the same
// PHP limitation). Carries its own offsets instead.
final class Frame
{
    /**
     * @param 'groups'|'range'|'rows'|null $kind
     * @param 'current row'|'group'|'no others'|'ties'|null $exclude
     */
    public function __construct(
        public readonly ?string $kind,
        public readonly FrameBound $start,
        public readonly ?FrameBound $end,
        public readonly ?string $exclude,
        public readonly int $startOffset,
        public readonly int $endOffset,
    ) {}
}
