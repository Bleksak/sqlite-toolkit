<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\FrameExclude;
use Bleksak\SqliteParser\Ast\Enum\FrameKind;

// Does not extend AbstractAstNode: the frame bound properties $start/$end clash
// with AbstractAstNode's int source-span properties (see CaseExpr for the same
// PHP limitation). Carries its own offsets instead.
final readonly class Frame
{
    public function __construct(
        public ?FrameKind $kind,
        public FrameBound $start,
        public ?FrameBound $end,
        public ?FrameExclude $exclude,
        public int $startOffset,
        public int $endOffset,
    ) {}

    public static function create(
        string|FrameBound $start,
        string|FrameKind|null $kind = null,
        ?FrameBound $end = null,
        string|FrameExclude|null $exclude = null,
    ): self {
        return new self(
            Coerce::enumOrNull($kind, FrameKind::class),
            $start instanceof FrameBound
                ? $start
                : throw new \TypeError('start must be a FrameBound'),
            $end,
            Coerce::enumOrNull($exclude, FrameExclude::class),
            0,
            0,
        );
    }
}
