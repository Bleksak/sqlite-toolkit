<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\FrameExclude;
use Bleksak\SqliteParser\Ast\Enum\FrameKind;
use Bleksak\SqliteParser\Ast\Frame;
use Bleksak\SqliteParser\Ast\FrameBound;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Ast\WindowSpec;

/**
 * A window specification as it is being assembled: an optional base
 * window it inherits from, PARTITION BY, ORDER BY, and a frame.
 *
 * @internal
 */
final class WindowSpecContext
{
    public ?Name $base = null;

    /** @var list<AbstractExpr> */
    public array $partitionBy = [];

    /** @var list<SortItem> */
    public array $orderBy = [];

    public ?FrameKind $frameKind = null;

    public ?FrameBound $frameStart = null;

    public ?FrameBound $frameEnd = null;

    public ?FrameExclude $exclude = null;

    public function __construct(
        /** Offset of the opening parenthesis. */
        public int $start,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
    ) {}

    public function toWindowSpec(int $end): WindowSpec
    {
        return new WindowSpec(
            base: $this->base,
            partitionBy: $this->partitionBy,
            orderBy: $this->orderBy,
            frame: $this->toFrame($end),
            start: $this->start,
            end: $end,
        );
    }

    private function toFrame(int $end): ?Frame
    {
        $start = $this->frameStart;

        if ($start === null) {
            return null;
        }

        return new Frame(
            kind: $this->frameKind,
            start: $start,
            end: $this->frameEnd,
            exclude: $this->exclude,
            startOffset: $start->start,
            endOffset: $end,
        );
    }
}
