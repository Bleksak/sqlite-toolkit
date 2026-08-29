<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\FrameExclude;
use Bleksak\SqliteParser\Ast\Enum\FrameKind;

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
        FrameBound $start,
        ?FrameKind $kind = null,
        ?FrameBound $end = null,
        ?FrameExclude $exclude = null,
    ): self {
        return new self($kind, $start, $end, $exclude, 0, 0);
    }
}
